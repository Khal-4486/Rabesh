import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../l10n/app_localizations.dart';
import '../../models/order.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/photo_picker.dart';

/// Request a return within the buyer-protection window (UC-10 / FR-10.*). The
/// customer picks a reason, adds an optional description and evidence photos.
/// Eligibility (delivered + within window + no existing return) is enforced by
/// the order model; the server re-validates on submit.
class RequestReturnScreen extends ConsumerStatefulWidget {
  const RequestReturnScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<RequestReturnScreen> createState() =>
      _RequestReturnScreenState();
}

class _RequestReturnScreenState extends ConsumerState<RequestReturnScreen> {
  final _formKey = GlobalKey<FormState>();
  final _descriptionController = TextEditingController();
  String? _reason;
  final List<String> _photos = [];
  bool _submitting = false;

  /// Predefined return reasons (kept out of l10n to stay in scope; localized
  /// inline by the current locale).
  List<_Reason> _reasons(AppLocalizations l10n) {
    if (l10n.isRtl) {
      return const [
        _Reason('wrong_part', 'قطعة خاطئة'),
        _Reason('not_as_described', 'مخالفة للوصف'),
        _Reason('defective', 'قطعة تالفة/معيبة'),
        _Reason('damaged_in_transit', 'تلف أثناء التوصيل'),
        _Reason('other', 'سبب آخر'),
      ];
    }
    return const [
      _Reason('wrong_part', 'Wrong part'),
      _Reason('not_as_described', 'Not as described'),
      _Reason('defective', 'Defective / faulty'),
      _Reason('damaged_in_transit', 'Damaged in transit'),
      _Reason('other', 'Other'),
    ];
  }

  @override
  void dispose() {
    _descriptionController.dispose();
    super.dispose();
  }

  Future<void> _addPhoto() async {
    final path = await pickImagePath(context);
    if (path != null && mounted) {
      setState(() => _photos.add(path));
    }
  }

  Future<void> _submit() async {
    final l10n = AppLocalizations.of(context);
    if (!_formKey.currentState!.validate()) return;
    if (_reason == null) {
      _snack(l10n.validationRequiredField);
      return;
    }

    setState(() => _submitting = true);
    try {
      await ref.read(orderServiceProvider).requestReturn(
            orderId: widget.orderId,
            reason: _reason!,
            description: _descriptionController.text.trim().isEmpty
                ? null
                : _descriptionController.text.trim(),
            images: _photos,
          );
      ref.invalidate(orderProvider(widget.orderId));
      ref.invalidate(ordersProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.returnSubmitted)),
      );
      context.pop();
    } on ApiException catch (e) {
      if (!mounted) return;
      _snack(e.firstErrorFor('reason') ?? e.message);
    } catch (_) {
      if (!mounted) return;
      _snack(l10n.commonSomethingWentWrong);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  void _snack(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: Theme.of(context).colorScheme.error,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final order = ref.watch(orderProvider(widget.orderId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.returnTitle)),
      body: AsyncValueView<Order>(
        value: order,
        onRetry: () => ref.invalidate(orderProvider(widget.orderId)),
        data: (order) {
          if (!order.canReturn) {
            return EmptyView(
              icon: Icons.shield_outlined,
              title: l10n.returnWindowClosed,
            );
          }
          return _buildForm(l10n, order);
        },
      ),
    );
  }

  Widget _buildForm(AppLocalizations l10n, Order order) {
    return Form(
      key: _formKey,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            l10n.orderCode(order.code),
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
          ),
          const SizedBox(height: 20),
          Text(l10n.returnReason,
              style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: 8),
          RadioGroup<String>(
            groupValue: _reason,
            onChanged: (v) => setState(() => _reason = v),
            child: Column(
              children: [
                for (final reason in _reasons(l10n))
                  RadioListTile<String>(
                    value: reason.value,
                    title: Text(reason.label),
                    contentPadding: EdgeInsets.zero,
                    dense: true,
                  ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          TextFormField(
            controller: _descriptionController,
            minLines: 3,
            maxLines: 6,
            decoration: InputDecoration(
              labelText: '${l10n.returnDescription} (${l10n.commonOptional})',
              alignLabelWithHint: true,
            ),
          ),
          const SizedBox(height: 20),
          Text(l10n.returnAddPhotos,
              style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: 8),
          Wrap(
            spacing: 10,
            runSpacing: 10,
            children: [
              for (var i = 0; i < _photos.length; i++)
                LocalPhotoThumbnail(
                  path: _photos[i],
                  onRemove: () => setState(() => _photos.removeAt(i)),
                ),
              if (_photos.length < 5)
                AddPhotoTile(
                  label: l10n.returnAddPhotos,
                  onTap: _addPhoto,
                ),
            ],
          ),
          const SizedBox(height: 28),
          PrimaryButton(
            label: l10n.returnSubmit,
            icon: Icons.send_rounded,
            loading: _submitting,
            onPressed: _submit,
          ),
        ],
      ),
    );
  }
}

class _Reason {
  const _Reason(this.value, this.label);

  final String value;
  final String label;
}
