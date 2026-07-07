import 'package:flutter/material.dart';

/// The Rabesh visual identity: a clean, modern automotive theme.
///
/// The palette centers on a deep "engine blue" primary with a warm amber accent
/// (think signal / caution lighting), on neutral gunmetal surfaces. Both a light
/// and a dark [ThemeData] are provided; the app selects between them with the
/// system brightness.
class AppTheme {
  const AppTheme._();

  // --- Brand palette ------------------------------------------------------
  static const Color _primary = Color(0xFF1F4E79); // engine blue
  static const Color _primaryDark = Color(0xFF15385A);
  static const Color _accent = Color(0xFFF2A20C); // signal amber
  static const Color _danger = Color(0xFFD64545);
  static const Color _success = Color(0xFF2E9E5B);
  static const Color _warning = Color(0xFFE8A100);

  static const Color _lightSurface = Color(0xFFF7F8FA);
  static const Color _lightCard = Color(0xFFFFFFFF);
  static const Color _darkSurface = Color(0xFF12161C);
  static const Color _darkCard = Color(0xFF1B212B);

  static const double _radius = 14;

  static Color get danger => _danger;
  static Color get success => _success;
  static Color get warning => _warning;
  static Color get accent => _accent;

  // --- Light --------------------------------------------------------------
  static ThemeData get light {
    const scheme = ColorScheme(
      brightness: Brightness.light,
      primary: _primary,
      onPrimary: Colors.white,
      primaryContainer: Color(0xFFD6E4F2),
      onPrimaryContainer: _primaryDark,
      secondary: _accent,
      onSecondary: Color(0xFF241A00),
      secondaryContainer: Color(0xFFFDE9C4),
      onSecondaryContainer: Color(0xFF3D2C00),
      error: _danger,
      onError: Colors.white,
      surface: _lightCard,
      onSurface: Color(0xFF1A1C1E),
      surfaceContainerHighest: Color(0xFFE8EBF0),
      onSurfaceVariant: Color(0xFF44474C),
      outline: Color(0xFF9AA0A8),
      outlineVariant: Color(0xFFC9CED6),
      shadow: Colors.black,
      scrim: Colors.black,
      inverseSurface: Color(0xFF2E3138),
      onInverseSurface: Color(0xFFF0F1F4),
      inversePrimary: Color(0xFFA6C8EC),
    );
    return _base(scheme, _lightSurface);
  }

  // --- Dark ---------------------------------------------------------------
  static ThemeData get dark {
    const scheme = ColorScheme(
      brightness: Brightness.dark,
      primary: Color(0xFF7EB0E3),
      onPrimary: Color(0xFF00325A),
      primaryContainer: _primaryDark,
      onPrimaryContainer: Color(0xFFD6E4F2),
      secondary: _accent,
      onSecondary: Color(0xFF3D2C00),
      secondaryContainer: Color(0xFF5A4200),
      onSecondaryContainer: Color(0xFFFDE9C4),
      error: Color(0xFFF2857F),
      onError: Color(0xFF5C0007),
      surface: _darkCard,
      onSurface: Color(0xFFE3E6EB),
      surfaceContainerHighest: Color(0xFF272E38),
      onSurfaceVariant: Color(0xFFB9BFC8),
      outline: Color(0xFF6C727C),
      outlineVariant: Color(0xFF3A414B),
      shadow: Colors.black,
      scrim: Colors.black,
      inverseSurface: Color(0xFFE3E6EB),
      onInverseSurface: Color(0xFF2E3138),
      inversePrimary: _primary,
    );
    return _base(scheme, _darkSurface);
  }

  // --- Shared shape / typography / component themes -----------------------
  static ThemeData _base(ColorScheme scheme, Color scaffoldBackground) {
    final isDark = scheme.brightness == Brightness.dark;

    final textTheme = _textTheme(scheme);

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: scaffoldBackground,
      textTheme: textTheme,
      splashFactory: InkSparkle.splashFactory,
      visualDensity: VisualDensity.adaptivePlatformDensity,
      appBarTheme: AppBarTheme(
        backgroundColor: scaffoldBackground,
        foregroundColor: scheme.onSurface,
        elevation: 0,
        scrolledUnderElevation: 2,
        centerTitle: true,
        titleTextStyle: textTheme.titleLarge?.copyWith(
          fontWeight: FontWeight.w700,
        ),
      ),
      cardTheme: CardThemeData(
        elevation: 0,
        color: scheme.surface,
        margin: EdgeInsets.zero,
        clipBehavior: Clip.antiAlias,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(_radius),
          side: BorderSide(color: scheme.outlineVariant, width: 1),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: isDark ? _darkCard : _lightCard,
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: _inputBorder(scheme.outlineVariant),
        enabledBorder: _inputBorder(scheme.outlineVariant),
        focusedBorder: _inputBorder(scheme.primary, width: 2),
        errorBorder: _inputBorder(scheme.error),
        focusedErrorBorder: _inputBorder(scheme.error, width: 2),
        labelStyle: TextStyle(color: scheme.onSurfaceVariant),
        hintStyle:
            TextStyle(color: scheme.onSurfaceVariant.withValues(alpha: 0.7)),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: scheme.primary,
          foregroundColor: scheme.onPrimary,
          elevation: 0,
          minimumSize: const Size.fromHeight(52),
          textStyle: textTheme.labelLarge?.copyWith(fontWeight: FontWeight.w700),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(_radius),
          ),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size.fromHeight(52),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(_radius),
          ),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: scheme.primary,
          minimumSize: const Size.fromHeight(52),
          side: BorderSide(color: scheme.outline),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(_radius),
          ),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(foregroundColor: scheme.primary),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: scheme.surfaceContainerHighest,
        selectedColor: scheme.primaryContainer,
        labelStyle: textTheme.labelMedium,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(_radius),
        ),
        side: BorderSide(color: scheme.outlineVariant),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: scheme.surface,
        indicatorColor: scheme.primaryContainer,
        elevation: 3,
        labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
        height: 68,
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          return textTheme.labelSmall?.copyWith(
            fontWeight: states.contains(WidgetState.selected)
                ? FontWeight.w700
                : FontWeight.w500,
          );
        }),
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: scheme.surface,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
      ),
      dividerTheme: DividerThemeData(
        color: scheme.outlineVariant,
        thickness: 1,
        space: 1,
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: scheme.inverseSurface,
        contentTextStyle: textTheme.bodyMedium?.copyWith(
          color: scheme.onInverseSurface,
        ),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(_radius),
        ),
      ),
      listTileTheme: ListTileThemeData(
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(_radius),
        ),
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(
        color: scheme.primary,
      ),
    );
  }

  static OutlineInputBorder _inputBorder(Color color, {double width = 1}) {
    return OutlineInputBorder(
      borderRadius: BorderRadius.circular(_radius),
      borderSide: BorderSide(color: color, width: width),
    );
  }

  static TextTheme _textTheme(ColorScheme scheme) {
    final base = Typography.material2021(platform: TargetPlatform.android)
        .black
        .apply(
          bodyColor: scheme.onSurface,
          displayColor: scheme.onSurface,
        );
    return base.copyWith(
      titleLarge: base.titleLarge?.copyWith(fontWeight: FontWeight.w700),
      titleMedium: base.titleMedium?.copyWith(fontWeight: FontWeight.w600),
      labelLarge: base.labelLarge?.copyWith(letterSpacing: 0.2),
    );
  }
}

/// Semantic colors for order / part / request statuses, resolved against the
/// active [ColorScheme]. Feature screens use these for status chips and badges.
class StatusColors {
  const StatusColors._();

  static Color forOrderStatus(BuildContext context, String status) {
    final scheme = Theme.of(context).colorScheme;
    switch (status) {
      case 'pending':
      case 'under_review':
        return AppTheme.warning;
      case 'accepted':
      case 'ready_for_pickup':
      case 'out_for_delivery':
        return scheme.primary;
      case 'delivered':
      case 'completed':
        return AppTheme.success;
      case 'rejected':
      case 'cancelled':
        return AppTheme.danger;
      default:
        return scheme.onSurfaceVariant;
    }
  }
}
