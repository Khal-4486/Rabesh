import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/constants.dart';
import '../../../l10n/app_localizations.dart';
import '../../../models/category.dart';
import '../../../models/vehicle.dart';
import '../../../services/catalog_service.dart';
import '../customer_providers.dart';

/// A modal bottom sheet for editing the catalog [PartFilters]. Presents make,
/// model (dependent on make), category, condition, brand, price range and city.
/// Returns the edited [PartFilters] via [Navigator.pop], or null when dismissed.
class CatalogFilterSheet extends ConsumerStatefulWidget {
  const CatalogFilterSheet({super.key, required this.initial});

  final PartFilters initial;

  static Future<PartFilters?> show(
    BuildContext context,
    PartFilters initial,
  ) {
    return showModalBottomSheet<PartFilters>(
      context: context,
      isScrollControlled: true,
      builder: (_) => CatalogFilterSheet(initial: initial),
    );
  }

  @override
  ConsumerState<CatalogFilterSheet> createState() => _CatalogFilterSheetState();
}

class _CatalogFilterSheetState extends ConsumerState<CatalogFilterSheet> {
  int? _makeId;
  int? _modelId;
  int? _categoryId;
  String? _condition;
  final _brandController = TextEditingController();
  final _cityController = TextEditingController();
  final _minPriceController = TextEditingController();
  final _maxPriceController = TextEditingController();

  @override
  void initState() {
    super.initState();
    final f = widget.initial;
    _makeId = f.makeId;
    _modelId = f.modelId;
    _categoryId = f.categoryId;
    _condition = f.condition;
    _brandController.text = f.brand ?? '';
    _cityController.text = f.city ?? '';
    _minPriceController.text = f.minPrice?.toStringAsFixed(0) ?? '';
    _maxPriceController.text = f.maxPrice?.toStringAsFixed(0) ?? '';
  }

  @override
  void dispose() {
    _brandController.dispose();
    _cityController.dispose();
    _minPriceController.dispose();
    _maxPriceController.dispose();
    super.dispose();
  }

  void _apply() {
    Navigator.of(context).pop(
      PartFilters(
        makeId: _makeId,
        modelId: _modelId,
        categoryId: _categoryId,
        condition: _condition,
        brand: _trimOrNull(_brandController.text),
        city: _trimOrNull(_cityController.text),
        minPrice: double.tryParse(_minPriceController.text.trim()),
        maxPrice: double.tryParse(_maxPriceController.text.trim()),
        // Preserve the existing sort/query — this sheet edits only the filters.
        sort: widget.initial.sort,
        query: widget.initial.query,
      ),
    );
  }

  void _clear() {
    Navigator.of(context).pop(
      PartFilters(sort: widget.initial.sort, query: widget.initial.query),
    );
  }

  String? _trimOrNull(String value) {
    final v = value.trim();
    return v.isEmpty ? null : v;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final makes = ref.watch(vehicleMakesProvider);
    final categories = ref.watch(categoriesProvider);
    final viewInsets = MediaQuery.of(context).viewInsets.bottom;

    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(bottom: viewInsets),
        child: DraggableScrollableSheet(
          expand: false,
          initialChildSize: 0.75,
          minChildSize: 0.5,
          maxChildSize: 0.95,
          builder: (context, scrollController) {
            return Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 8, 4),
                  child: Row(
                    children: [
                      Text(
                        l10n.catalogFilters,
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                      const Spacer(),
                      TextButton(
                        onPressed: _clear,
                        child: Text(l10n.catalogClearFilters),
                      ),
                    ],
                  ),
                ),
                const Divider(height: 1),
                Expanded(
                  child: ListView(
                    controller: scrollController,
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                    children: [
                      // Make
                      makes.when(
                        loading: () => const _FieldLoader(),
                        error: (_, __) => const SizedBox.shrink(),
                        data: (list) => _MakeDropdown(
                          makes: list,
                          value: _makeId,
                          onChanged: (id) => setState(() {
                            _makeId = id;
                            _modelId = null; // reset dependent model
                          }),
                        ),
                      ),
                      const SizedBox(height: 12),
                      // Model (depends on make)
                      if (_makeId != null) ...[
                        Consumer(
                          builder: (context, ref, _) {
                            final models =
                                ref.watch(vehicleModelsProvider(_makeId!));
                            return models.when(
                              loading: () => const _FieldLoader(),
                              error: (_, __) => const SizedBox.shrink(),
                              data: (list) => _ModelDropdown(
                                models: list,
                                value: _modelId,
                                onChanged: (id) =>
                                    setState(() => _modelId = id),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 12),
                      ],
                      // Category
                      categories.when(
                        loading: () => const _FieldLoader(),
                        error: (_, __) => const SizedBox.shrink(),
                        data: (list) => _CategoryDropdown(
                          categories: _flatten(list),
                          value: _categoryId,
                          onChanged: (id) => setState(() => _categoryId = id),
                        ),
                      ),
                      const SizedBox(height: 16),
                      // Condition
                      Text(l10n.filterCondition,
                          style: Theme.of(context).textTheme.labelLarge),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        children: [
                          for (final c in PartConditions.all)
                            ChoiceChip(
                              label: Text(l10n.conditionLabel(c)),
                              selected: _condition == c,
                              onSelected: (sel) => setState(
                                  () => _condition = sel ? c : null),
                            ),
                        ],
                      ),
                      const SizedBox(height: 16),
                      // Brand + City
                      TextField(
                        controller: _brandController,
                        decoration: InputDecoration(labelText: l10n.filterBrand),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _cityController,
                        decoration: InputDecoration(labelText: l10n.filterCity),
                      ),
                      const SizedBox(height: 12),
                      // Price range
                      Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _minPriceController,
                              keyboardType: TextInputType.number,
                              decoration: InputDecoration(
                                labelText: l10n.filterMinPrice,
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: TextField(
                              controller: _maxPriceController,
                              keyboardType: TextInputType.number,
                              decoration: InputDecoration(
                                labelText: l10n.filterMaxPrice,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const Divider(height: 1),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: _apply,
                      child: Text(l10n.catalogApplyFilters),
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }

  /// Flattens the category tree into a single selectable list, keeping order.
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

class _MakeDropdown extends StatelessWidget {
  const _MakeDropdown({
    required this.makes,
    required this.value,
    required this.onChanged,
  });

  final List<VehicleMake> makes;
  final int? value;
  final ValueChanged<int?> onChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return DropdownButtonFormField<int?>(
      initialValue: value,
      isExpanded: true,
      decoration: InputDecoration(labelText: l10n.filterMake),
      items: [
        DropdownMenuItem(value: null, child: Text(l10n.commonNo)),
        for (final m in makes)
          DropdownMenuItem(value: m.id, child: Text(m.name)),
      ],
      onChanged: onChanged,
    );
  }
}

class _ModelDropdown extends StatelessWidget {
  const _ModelDropdown({
    required this.models,
    required this.value,
    required this.onChanged,
  });

  final List<VehicleModel> models;
  final int? value;
  final ValueChanged<int?> onChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return DropdownButtonFormField<int?>(
      initialValue: value,
      isExpanded: true,
      decoration: InputDecoration(labelText: l10n.filterModel),
      items: [
        DropdownMenuItem(value: null, child: Text(l10n.commonNo)),
        for (final m in models)
          DropdownMenuItem(value: m.id, child: Text(m.name)),
      ],
      onChanged: onChanged,
    );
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
      decoration: InputDecoration(labelText: l10n.filterCategory),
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

class _FieldLoader extends StatelessWidget {
  const _FieldLoader();

  @override
  Widget build(BuildContext context) {
    return const Padding(
      padding: EdgeInsets.symmetric(vertical: 12),
      child: LinearProgressIndicator(),
    );
  }
}
