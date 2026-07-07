import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../l10n/app_localizations.dart';
import '../../models/vin_decode_result.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/cart_action.dart';
import 'widgets/part_card.dart';

/// VIN search (UC-03 / FR-3.*). The customer enters a 17-character VIN; the app
/// decodes it via `GET /vin/{vin}` and shows the resolved vehicle plus the
/// ranked list of compatible parts.
class VinSearchScreen extends ConsumerStatefulWidget {
  const VinSearchScreen({super.key});

  @override
  ConsumerState<VinSearchScreen> createState() => _VinSearchScreenState();
}

class _VinSearchScreenState extends ConsumerState<VinSearchScreen> {
  final _controller = TextEditingController();
  final _formKey = GlobalKey<FormState>();

  /// The submitted, normalized VIN currently being decoded (null before search).
  String? _submittedVin;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _submit() {
    if (!_formKey.currentState!.validate()) return;
    FocusScope.of(context).unfocus();
    setState(() => _submittedVin = _controller.text.trim().toUpperCase());
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.vinTitle),
        actions: const [CartAction(), SizedBox(width: 4)],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Form(
              key: _formKey,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  TextFormField(
                    controller: _controller,
                    textCapitalization: TextCapitalization.characters,
                    maxLength: 17,
                    textInputAction: TextInputAction.search,
                    onFieldSubmitted: (_) => _submit(),
                    inputFormatters: [
                      LengthLimitingTextInputFormatter(17),
                      // VINs use A-Z (excluding I,O,Q) and 0-9; accept the
                      // superset and let the server do strict validation.
                      FilteringTextInputFormatter.allow(
                        RegExp('[a-zA-Z0-9]'),
                      ),
                      _UpperCaseFormatter(),
                    ],
                    decoration: InputDecoration(
                      labelText: l10n.vinTitle,
                      hintText: l10n.vinHint,
                      prefixIcon: const Icon(Icons.tag_rounded),
                    ),
                    validator: (value) {
                      final v = (value ?? '').trim();
                      if (v.isEmpty) return l10n.validationRequiredField;
                      if (v.length != 17) return l10n.validationVinLength;
                      return null;
                    },
                  ),
                  const SizedBox(height: 4),
                  PrimaryButton(
                    label: l10n.vinDecode,
                    icon: Icons.search_rounded,
                    onPressed: _submit,
                  ),
                ],
              ),
            ),
          ),
          const Divider(height: 1),
          Expanded(
            child: _submittedVin == null
                ? EmptyView(
                    icon: Icons.qr_code_scanner_rounded,
                    title: l10n.vinHint,
                  )
                : _VinResults(vin: _submittedVin!),
          ),
        ],
      ),
    );
  }
}

class _VinResults extends ConsumerWidget {
  const _VinResults({required this.vin});

  final String vin;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final result = ref.watch(vinDecodeProvider(vin));

    return result.when(
      loading: () => const LoadingView(),
      error: (error, _) {
        if (error is ApiException && error.isNotFound) {
          return EmptyView(
            icon: Icons.search_off_rounded,
            title: l10n.vinNotFound,
          );
        }
        return ErrorView(
          error: error,
          onRetry: () => ref.invalidate(vinDecodeProvider(vin)),
        );
      },
      data: (VinDecodeResult decode) {
        if (!decode.decoded) {
          return EmptyView(
            icon: Icons.search_off_rounded,
            title: l10n.vinNotFound,
          );
        }
        return RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(vinDecodeProvider(vin));
            await ref.read(vinDecodeProvider(vin).future);
          },
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _VehicleCard(result: decode),
              const SizedBox(height: 20),
              Text(
                l10n.vinCompatibleParts,
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
              ),
              const SizedBox(height: 12),
              if (decode.compatibleParts.isEmpty)
                EmptyView(
                  icon: Icons.inventory_2_outlined,
                  title: l10n.catalogNoResults,
                )
              else
                for (final part in decode.compatibleParts)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: PartListTile(part: part),
                  ),
            ],
          ),
        );
      },
    );
  }
}

class _VehicleCard extends StatelessWidget {
  const _VehicleCard({required this.result});

  final VinDecodeResult result;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final vehicle = result.vehicle!;
    return Card(
      color: scheme.primaryContainer,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            Icon(Icons.directions_car_filled_rounded,
                size: 36, color: scheme.onPrimaryContainer),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    vehicle.label.isEmpty
                        ? result.vin
                        : vehicle.label,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                          color: scheme.onPrimaryContainer,
                          fontWeight: FontWeight.w800,
                        ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    result.vin,
                    style: Theme.of(context).textTheme.labelMedium?.copyWith(
                          color: scheme.onPrimaryContainer
                              .withValues(alpha: 0.8),
                          letterSpacing: 1.5,
                        ),
                  ),
                  if (vehicle.bodyType != null &&
                      vehicle.bodyType!.isNotEmpty) ...[
                    const SizedBox(height: 2),
                    Text(
                      vehicle.bodyType!,
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(
                            color: scheme.onPrimaryContainer
                                .withValues(alpha: 0.8),
                          ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Forces typed VIN characters to upper case while preserving the cursor.
class _UpperCaseFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    return newValue.copyWith(text: newValue.text.toUpperCase());
  }
}
