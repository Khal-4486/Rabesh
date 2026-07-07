import '../core/constants.dart';
import 'json.dart';
import 'merchant_profile.dart';

/// The authenticated (or referenced) user. Mirrors the `users` table /
/// `/auth/me` resource (DATA_MODEL.md, API_CONTRACT.md).
class User {
  const User({
    required this.id,
    required this.name,
    required this.phone,
    required this.email,
    required this.role,
    required this.status,
    this.avatarPath,
    required this.locale,
    this.lastLoginAt,
    this.merchantProfile,
  });

  final int id;
  final String name;
  final String phone;
  final String email;

  /// Raw role string (`customer` | `merchant` | `driver` | `admin`).
  final String role;

  /// Raw status string (`active` | `pending` | `rejected` | `banned`).
  final String status;

  final String? avatarPath;
  final String locale;
  final DateTime? lastLoginAt;

  /// Present only for merchants who have completed their shop profile.
  final MerchantProfile? merchantProfile;

  bool get isCustomer => role == Roles.customer;
  bool get isDriver => role == Roles.driver;
  bool get isMerchant => role == Roles.merchant;
  bool get isAdmin => role == Roles.admin;

  bool get isActive => status == UserStatuses.active;
  bool get isPending => status == UserStatuses.pending;

  /// True when this role belongs on the mobile app (Customer / Driver).
  bool get usesMobileApp => Roles.mobile.contains(role);

  factory User.fromJson(dynamic json) {
    final map = asMap(json);
    return User(
      id: asInt(map['id']),
      name: asString(map['name']),
      phone: asString(map['phone']),
      email: asString(map['email']),
      role: asString(map['role'], Roles.customer),
      status: asString(map['status'], UserStatuses.active),
      avatarPath: asStringOrNull(map['avatar_path']),
      locale: asString(map['locale'], AppConstants.localeAr),
      lastLoginAt: asDateTime(map['last_login_at']),
      merchantProfile: map['merchant_profile'] == null
          ? null
          : MerchantProfile.fromJson(map['merchant_profile']),
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'phone': phone,
        'email': email,
        'role': role,
        'status': status,
        'avatar_path': avatarPath,
        'locale': locale,
        'last_login_at': lastLoginAt?.toIso8601String(),
      };

  User copyWith({String? locale, String? name, String? avatarPath}) {
    return User(
      id: id,
      name: name ?? this.name,
      phone: phone,
      email: email,
      role: role,
      status: status,
      avatarPath: avatarPath ?? this.avatarPath,
      locale: locale ?? this.locale,
      lastLoginAt: lastLoginAt,
      merchantProfile: merchantProfile,
    );
  }
}
