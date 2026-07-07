import 'dart:ui';

import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'constants.dart';
import 'storage.dart';

/// Holds the active app [Locale]. Arabic is the default (RTL); the choice is
/// persisted so it survives restarts. `null` from storage means "use default".
class LocaleController extends StateNotifier<Locale> {
  LocaleController(this._storage) : super(_initial(_storage));

  final Storage _storage;

  static Locale _initial(Storage storage) {
    final code = storage.locale;
    if (code == AppConstants.localeEn) return const Locale('en');
    return const Locale('ar');
  }

  bool get isArabic => state.languageCode == AppConstants.localeAr;

  /// Switches to [code] (`ar` | `en`) and persists it.
  Future<void> setLocale(String code) async {
    final normalized =
        code == AppConstants.localeEn ? AppConstants.localeEn : AppConstants.localeAr;
    await _storage.setLocale(normalized);
    state = Locale(normalized);
  }

  Future<void> toggle() => setLocale(
        isArabic ? AppConstants.localeEn : AppConstants.localeAr,
      );
}
