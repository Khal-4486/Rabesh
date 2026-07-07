import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/router.dart';
import '../../l10n/app_localizations.dart';
import '../../models/category.dart';
import '../../providers.dart';
import '../../shared/widgets/widgets.dart';
import 'customer_providers.dart';
import 'widgets/photo_picker.dart';

/// Create a reverse-auction part request (UC-07 / FR-7.1): the customer names
/// the part, optionally attaches a VIN, category and photo, and posts it for
/// merchants to bid on. On success it routes to the request detail.
class CreatePartRequestScreen extends ConsumerStatefulWidget {
  const CreatePartRequestScreen({super.key});

  @override
  ConsumerState<CreatePartRequestScreen> createState() =>
      _CreatePartRequestScreenState();
}

class _CreatePartRequestScreenState
    extends ConsumerState<CreatePartRequestScreen> {
  final _formKey = GlobalKey<FormState>();
  final _partNameController = TextEditingController();
  final _vinController = TextEditingController();
  final _descriptionController = TextEditingController();

  int? _categoryId;
  String? _photoPath;
  bool _submitting = false;

  @override
  void dispose() {
    _partNameController.dispose();
    _vinController.dispose();
    _descriptionController.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto() async {
    final path = await pickImagePath(context);
    if (path != null) setState(() => _photoPath = path);
  }

  Future<void> _submit() async {
    final l10n = AppLocalizations.of(context);
    if (!_formKey.currentState!.validate()) return;

    final vin = _vinController.text.trim();
    setState(() => _submitting = true);
    try {
      final request = await ref.read(partRequestServiceProvider).create(
            partName: _partNameController.text.trim(),
            vin: vin.isEmpty ? null : vin.toUpperCase(),
            categoryId: _categoryId,
            description: _descriptionController.text.trim().isEmpty
                ? null
                : _descriptionController.text.trim(),
            photo: _photoPath,
          );
      ref.invalidate(partRequestsProvider);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.requestSubmitted)),
      );
      context.pushReplacementNamed(
        AppRoute.partRequestDetail.name,
        pathParameters: {'requestId': request.id.toString()},
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      _snack(
        e.firstErrorFor('part_name') ?? e.firstErrorFor('vin') ?? e.message,
      );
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
    final categories = ref.watch(categoriesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.requestCreate)),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            TextFormField(
              controller: _partNameController,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: l10n.requestPartName,
                prefixIcon: const Icon(Icons.build_outlined),
              ),
              validator: (v) => (v == null || v.trim().isEmpty)
                  ? l10n.validationRequiredField
                  : null,
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _vinController,
              textCapitalization: TextCapitalization.characters,
              maxLength: 17,
              inputFormatters: [
                LengthLimitingTextInputFormatter(17),
                FilteringTextInputFormatter.allow(RegExp('[a-zA-Z0-9]')),
              ],
              decoration: InputDecoration(
                labelText: '${l10n.requestVin} (${l10n.commonOptional})',
                prefixIcon: const Icon(Icons.tag_rounded),
                counterText: '',
              ),
              validator: (v) {
                final vin = (v ?? '').trim();
                if (vin.isNotEmpty && vin.length != 17) {
                  return l10n.validationVinLength;
                }
                return null;
              },
            ),
            const SizedBox(height: 16),
            categories.when(
              loading: () => const LinearProgressIndicator(),
              error: (_, __) => const SizedBox.shrink(),
              data: (list) => _CategoryDropdown(
                categories: _flatten(list),
                value: _categoryId,
                onChanged: (id) => setState(() => _categoryId = id),
              ),
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _descriptionController,
              minLines: 3,
              maxLines: 6,
              decoration: InputDecoration(
                labelText: '${l10n.requestDescription} (${l10n.commonOptional})',
                alignLabelWithHint: true,
              ),
            ),
            const SizedBox(height: 20),
            Text(
              '${l10n.requestAddPhoto} (${l10n.commonOptional})',
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 8),
            _photoPath == null
                ? AddPhotoTile(
                    label: l10n.requestAddPhoto,
                    onTap: _pickPhoto,
                  )
                : LocalPhotoThumbnail(
                    path: _photoPath!,
                    onRemove: () => setState(() => _photoPath = null),
                  ),
            const SizedBox(height: 28),
            PrimaryButton(
              label: l10n.requestSubmit,
              icon: Icons.send_rounded,
              loading: _submitting,
              onPressed: _submit,
            ),
          ],
        ),
      ),
    );
  }

  List<Category> _flatten(List<Category> roots) {
    final out = <Category>[];
    void walk(List<Category> items) {
      for (final c in items) {
        out.add(c);
        if (c.hasChildren) walk(c.children);
      }
    }

    walk(roots);
    return out;
  }
}

class _CategoryDropdown extends StatelessWidget {
  const _CategoryDropdown({
    required this.categories,
    required this.value,
    required this.onChanged,
  });

  final List<Category> categories;
  final int? value;
  final ValueChanged<int?> onChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return DropdownButtonFormField<int?>(
      initialValue: value,
      isExpanded: true,
      decoration: InputDecoration(
        labelText: '${l10n.requestCategory} (${l10n.commonOptional})',
        prefixIcon: const Icon(Icons.category_outlined),
      ),
      items: [
        DropdownMenuItem(value: null, child: Text(l10n.commonNo)),
        for (final c in categories)
          DropdownMenuItem(
            value: c.id,
            child: Text(
              c.parentId == null ? c.name : '— ${c.name}',
              overflow: TextOverflow.ellipsis,
            ),
          ),
      ],
      onChanged: onChanged,
    );
  }
}
