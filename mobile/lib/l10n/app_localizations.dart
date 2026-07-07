import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';

import 'strings_ar.dart';
import 'strings_en.dart';

/// Hand-written localization surface for Rabesh.
///
/// This provides the same `AppLocalizations.of(context)` API that Flutter's
/// `gen-l10n` would generate from `lib/core/l10n/app_{ar,en}.arb`, but without a
/// build step so the scaffold compiles as-is. The ARB files remain the human
/// source of truth; the string maps in `strings_en.dart` / `strings_ar.dart`
/// mirror them one-to-one. Arabic is the default locale and renders RTL.
class AppLocalizations {
  AppLocalizations(this.locale)
      : _strings = locale.languageCode == 'ar' ? arStrings : enStrings;

  final Locale locale;
  final Map<String, String> _strings;

  static const List<Locale> supportedLocales = [
    Locale('ar'),
    Locale('en'),
  ];

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  static AppLocalizations of(BuildContext context) {
    final instance = Localizations.of<AppLocalizations>(
      context,
      AppLocalizations,
    );
    assert(instance != null, 'No AppLocalizations found in context');
    return instance!;
  }

  bool get isRtl => locale.languageCode == 'ar';

  /// Looks up [key], falling back to English then to the key itself.
  String _get(String key) => _strings[key] ?? enStrings[key] ?? key;

  String _fill(String template, Map<String, String> args) {
    var result = template;
    args.forEach((name, value) {
      result = result.replaceAll('{$name}', value);
    });
    return result;
  }

  // --- Common -------------------------------------------------------------
  String get appName => _get('appName');
  String get commonLoading => _get('commonLoading');
  String get commonRetry => _get('commonRetry');
  String get commonCancel => _get('commonCancel');
  String get commonConfirm => _get('commonConfirm');
  String get commonSave => _get('commonSave');
  String get commonSend => _get('commonSend');
  String get commonSearch => _get('commonSearch');
  String get commonNext => _get('commonNext');
  String get commonBack => _get('commonBack');
  String get commonClose => _get('commonClose');
  String get commonYes => _get('commonYes');
  String get commonNo => _get('commonNo');
  String get commonOptional => _get('commonOptional');
  String get commonRequired => _get('commonRequired');
  String get commonSomethingWentWrong => _get('commonSomethingWentWrong');
  String get commonNoConnection => _get('commonNoConnection');
  String get commonNothingHere => _get('commonNothingHere');
  String get commonSeeAll => _get('commonSeeAll');

  // --- Language -----------------------------------------------------------
  String get languageArabic => _get('languageArabic');
  String get languageEnglish => _get('languageEnglish');
  String get changeLanguage => _get('changeLanguage');

  // --- Auth ---------------------------------------------------------------
  String get authSignIn => _get('authSignIn');
  String get authSignUp => _get('authSignUp');
  String get authSignOut => _get('authSignOut');
  String get authEmailOrPhone => _get('authEmailOrPhone');
  String get authEmail => _get('authEmail');
  String get authPhone => _get('authPhone');
  String get authName => _get('authName');
  String get authPassword => _get('authPassword');
  String get authConfirmPassword => _get('authConfirmPassword');
  String get authForgotPassword => _get('authForgotPassword');
  String get authNoAccount => _get('authNoAccount');
  String get authHaveAccount => _get('authHaveAccount');
  String get authResetLinkSent => _get('authResetLinkSent');
  String get authRoleQuestion => _get('authRoleQuestion');
  String get authRoleCustomer => _get('authRoleCustomer');
  String get authRoleDriver => _get('authRoleDriver');
  String get authMerchantAdminWebNote => _get('authMerchantAdminWebNote');
  String get authPendingApproval => _get('authPendingApproval');
  String get authAccountRejected => _get('authAccountRejected');
  String get authAccountBanned => _get('authAccountBanned');

  // --- Validation ---------------------------------------------------------
  String get validationRequiredField => _get('validationRequiredField');
  String get validationEmailInvalid => _get('validationEmailInvalid');
  String get validationPasswordTooShort => _get('validationPasswordTooShort');
  String get validationPasswordsMismatch => _get('validationPasswordsMismatch');
  String get validationVinLength => _get('validationVinLength');

  // --- Portal-only --------------------------------------------------------
  String get portalOnlyTitle => _get('portalOnlyTitle');
  String get portalOnlyMessage => _get('portalOnlyMessage');
  String get portalOnlyOpenWeb => _get('portalOnlyOpenWeb');

  // --- Navigation ---------------------------------------------------------
  String get navHome => _get('navHome');
  String get navSearch => _get('navSearch');
  String get navRequests => _get('navRequests');
  String get navOrders => _get('navOrders');
  String get navProfile => _get('navProfile');
  String get navDeliveries => _get('navDeliveries');

  // --- Home ---------------------------------------------------------------
  String get homeTitle => _get('homeTitle');
  String get homeSearchByVin => _get('homeSearchByVin');
  String get homeBrowseCatalog => _get('homeBrowseCatalog');
  String get homeCategories => _get('homeCategories');
  String get homeFeatured => _get('homeFeatured');

  // --- VIN ----------------------------------------------------------------
  String get vinTitle => _get('vinTitle');
  String get vinHint => _get('vinHint');
  String get vinDecode => _get('vinDecode');
  String get vinNotFound => _get('vinNotFound');
  String get vinCompatibleParts => _get('vinCompatibleParts');

  // --- Catalog / filters --------------------------------------------------
  String get catalogTitle => _get('catalogTitle');
  String get catalogFilters => _get('catalogFilters');
  String get catalogSort => _get('catalogSort');
  String get catalogSortPriceAsc => _get('catalogSortPriceAsc');
  String get catalogSortPriceDesc => _get('catalogSortPriceDesc');
  String get catalogSortRating => _get('catalogSortRating');
  String get catalogSortNewest => _get('catalogSortNewest');
  String get catalogNoResults => _get('catalogNoResults');
  String get catalogApplyFilters => _get('catalogApplyFilters');
  String get catalogClearFilters => _get('catalogClearFilters');
  String get filterMake => _get('filterMake');
  String get filterModel => _get('filterModel');
  String get filterCategory => _get('filterCategory');
  String get filterCondition => _get('filterCondition');
  String get filterBrand => _get('filterBrand');
  String get filterMinPrice => _get('filterMinPrice');
  String get filterMaxPrice => _get('filterMaxPrice');
  String get filterCity => _get('filterCity');

  // --- Condition ----------------------------------------------------------
  String get conditionNew => _get('conditionNew');
  String get conditionUsed => _get('conditionUsed');
  String get conditionRefurbished => _get('conditionRefurbished');

  /// Localized label for a raw `parts.condition` value.
  String conditionLabel(String condition) {
    switch (condition) {
      case 'new':
        return conditionNew;
      case 'used':
        return conditionUsed;
      case 'refurbished':
        return conditionRefurbished;
      default:
        return condition;
    }
  }

  // --- Part ---------------------------------------------------------------
  String get partOemNumber => _get('partOemNumber');
  String get partBrand => _get('partBrand');
  String get partCondition => _get('partCondition');
  String get partStock => _get('partStock');
  String get partOutOfStock => _get('partOutOfStock');
  String get partCompatibility => _get('partCompatibility');
  String get partSeller => _get('partSeller');
  String get partAddToCart => _get('partAddToCart');
  String get partBuyNow => _get('partBuyNow');
  String get partContactSeller => _get('partContactSeller');
  String get partAddedToCart => _get('partAddedToCart');

  // --- Favorites ----------------------------------------------------------
  String get favoritesTitle => _get('favoritesTitle');
  String get favoritesEmpty => _get('favoritesEmpty');

  // --- Cart ---------------------------------------------------------------
  String get cartTitle => _get('cartTitle');
  String get cartEmpty => _get('cartEmpty');
  String get cartSubtotal => _get('cartSubtotal');
  String get cartDeliveryFee => _get('cartDeliveryFee');
  String get cartTotal => _get('cartTotal');
  String get cartCheckout => _get('cartCheckout');
  String get cartRemove => _get('cartRemove');

  // --- Checkout -----------------------------------------------------------
  String get checkoutTitle => _get('checkoutTitle');
  String get checkoutDeliveryAddress => _get('checkoutDeliveryAddress');
  String get checkoutCity => _get('checkoutCity');
  String get checkoutPaymentCod => _get('checkoutPaymentCod');
  String get checkoutPlaceOrder => _get('checkoutPlaceOrder');
  String get checkoutOrderPlaced => _get('checkoutOrderPlaced');

  // --- Orders -------------------------------------------------------------
  String get ordersTitle => _get('ordersTitle');
  String get ordersEmpty => _get('ordersEmpty');
  String orderCode(String code) => _fill(_get('orderCode'), {'code': code});
  String get orderTotal => _get('orderTotal');
  String orderPlacedOn(String date) =>
      _fill(_get('orderPlacedOn'), {'date': date});
  String get orderTrack => _get('orderTrack');
  String get orderItems => _get('orderItems');

  // --- Status labels ------------------------------------------------------
  String get statusPending => _get('statusPending');
  String get statusAccepted => _get('statusAccepted');
  String get statusRejected => _get('statusRejected');
  String get statusReadyForPickup => _get('statusReadyForPickup');
  String get statusOutForDelivery => _get('statusOutForDelivery');
  String get statusDelivered => _get('statusDelivered');
  String get statusCompleted => _get('statusCompleted');
  String get statusCancelled => _get('statusCancelled');
  String get statusUnderReview => _get('statusUnderReview');

  /// Localized label for a raw `orders.status` value.
  String orderStatusLabel(String status) {
    switch (status) {
      case 'pending':
        return statusPending;
      case 'accepted':
        return statusAccepted;
      case 'rejected':
        return statusRejected;
      case 'ready_for_pickup':
        return statusReadyForPickup;
      case 'out_for_delivery':
        return statusOutForDelivery;
      case 'delivered':
        return statusDelivered;
      case 'completed':
        return statusCompleted;
      case 'cancelled':
        return statusCancelled;
      case 'under_review':
        return statusUnderReview;
      default:
        return status;
    }
  }

  // --- Tracking -----------------------------------------------------------
  String get trackingTitle => _get('trackingTitle');
  String get trackingLiveLocation => _get('trackingLiveLocation');
  String get trackingNoLocation => _get('trackingNoLocation');
  String get trackingHistory => _get('trackingHistory');

  // --- Return -------------------------------------------------------------
  String get returnTitle => _get('returnTitle');
  String get returnReason => _get('returnReason');
  String get returnDescription => _get('returnDescription');
  String get returnAddPhotos => _get('returnAddPhotos');
  String get returnSubmit => _get('returnSubmit');
  String get returnSubmitted => _get('returnSubmitted');
  String get returnWindowClosed => _get('returnWindowClosed');

  // --- Review -------------------------------------------------------------
  String get reviewTitle => _get('reviewTitle');
  String get reviewRating => _get('reviewRating');
  String get reviewComment => _get('reviewComment');
  String get reviewSubmit => _get('reviewSubmit');
  String get reviewSubmitted => _get('reviewSubmitted');

  // --- Part requests ------------------------------------------------------
  String get requestsTitle => _get('requestsTitle');
  String get requestsEmpty => _get('requestsEmpty');
  String get requestCreate => _get('requestCreate');
  String get requestPartName => _get('requestPartName');
  String get requestVehicle => _get('requestVehicle');
  String get requestVin => _get('requestVin');
  String get requestCategory => _get('requestCategory');
  String get requestDescription => _get('requestDescription');
  String get requestAddPhoto => _get('requestAddPhoto');
  String get requestSubmit => _get('requestSubmit');
  String get requestSubmitted => _get('requestSubmitted');
  String get requestBids => _get('requestBids');
  String get requestAcceptBid => _get('requestAcceptBid');
  String get requestBidAccepted => _get('requestBidAccepted');
  String requestExpiresOn(String date) =>
      _fill(_get('requestExpiresOn'), {'date': date});

  /// Pluralized bid count. Uses simple rules; the ARB carries full ICU forms.
  String requestBidsCount(int count) {
    if (isRtl) {
      if (count == 0) return 'لا توجد عروض بعد';
      if (count == 1) return 'عرض واحد';
      if (count == 2) return 'عرضان';
      if (count >= 3 && count <= 10) return '$count عروض';
      return '$count عرضًا';
    }
    if (count == 0) return 'No bids yet';
    if (count == 1) return '1 bid';
    return '$count bids';
  }

  // --- Chat ---------------------------------------------------------------
  String get chatTitle => _get('chatTitle');
  String get chatEmpty => _get('chatEmpty');
  String get chatMessageHint => _get('chatMessageHint');
  String get chatAttachImage => _get('chatAttachImage');
  String get chatNewConversation => _get('chatNewConversation');

  // --- Profile ------------------------------------------------------------
  String get profileTitle => _get('profileTitle');
  String get profileEditProfile => _get('profileEditProfile');
  String get profileNotifications => _get('profileNotifications');
  String get profileLanguage => _get('profileLanguage');
  String get profileSignOut => _get('profileSignOut');
  String get profileSignOutConfirm => _get('profileSignOutConfirm');

  // --- Notifications ------------------------------------------------------
  String get notificationsTitle => _get('notificationsTitle');
  String get notificationsEmpty => _get('notificationsEmpty');

  // --- Driver -------------------------------------------------------------
  String get driverDeliveriesTitle => _get('driverDeliveriesTitle');
  String get driverAvailable => _get('driverAvailable');
  String get driverAssigned => _get('driverAssigned');
  String get driverNoDeliveries => _get('driverNoDeliveries');
  String get driverAcceptTask => _get('driverAcceptTask');
  String get driverTaskAccepted => _get('driverTaskAccepted');
  String get driverMarkPickedUp => _get('driverMarkPickedUp');
  String get driverMarkOutForDelivery => _get('driverMarkOutForDelivery');
  String get driverMarkDelivered => _get('driverMarkDelivered');
  String get driverCodCollected => _get('driverCodCollected');
  String get driverNavigate => _get('driverNavigate');
  String get driverCustomer => _get('driverCustomer');
  String get driverDeliveryAddress => _get('driverDeliveryAddress');
  String get driverStatusUpdated => _get('driverStatusUpdated');

  // --- Money --------------------------------------------------------------
  String priceWithCurrency(String amount, String currency) =>
      _fill(_get('priceWithCurrency'), {
        'amount': amount,
        'currency': currency,
      });
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  bool isSupported(Locale locale) =>
      const {'ar', 'en'}.contains(locale.languageCode);

  @override
  Future<AppLocalizations> load(Locale locale) =>
      SynchronousFuture(AppLocalizations(locale));

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}
