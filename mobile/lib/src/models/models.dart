import '../core/api_client.dart';

int? _int(dynamic v) => v is int
    ? v
    : (v is num ? v.toInt() : (v is String ? int.tryParse(v) : null));
String _str(dynamic v) => v?.toString() ?? '';
DateTime? _date(dynamic v) => v is String ? DateTime.tryParse(v) : null;

class AppUser {
  AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.emailVerified,
    required this.mfaEnabled,
  });
  final int id;
  final String name;
  final String email;
  final bool emailVerified;
  final bool mfaEnabled;

  factory AppUser.fromJson(Json j) => AppUser(
    id: _int(j['id']) ?? 0,
    name: _str(j['name']),
    email: _str(j['email']),
    emailVerified: j['email_verified'] == true,
    mfaEnabled: j['mfa_enabled'] == true,
  );
}

class CardProduct {
  CardProduct({
    required this.id,
    required this.name,
    required this.issuer,
    required this.network,
    this.programme,
    this.annualFeePaise,
    this.joiningFeePaise,
    this.forexMarkupBps,
    this.lastVerifiedAt,
    this.isDemo = false,
    this.tags = const [],
    this.raw = const {},
  });
  final int id;
  final String name;
  final String issuer;
  final String network;
  final String? programme;
  final int? annualFeePaise;
  final int? joiningFeePaise;
  final int? forexMarkupBps;
  final DateTime? lastVerifiedAt;
  final bool isDemo;
  final List<String> tags;
  final Json raw;

  List<Json> get rules => ((raw['rules'] as List?) ?? const []).cast<Json>();

  factory CardProduct.fromJson(Json j) => CardProduct(
    id: _int(j['id']) ?? 0,
    name: _str(j['name']),
    issuer: _str((j['issuer'] as Map?)?['name']),
    network: _str((j['network'] as Map?)?['name']),
    programme: (j['programme'] as Map?)?['name']?.toString(),
    annualFeePaise: _int(j['annual_fee_paise']),
    joiningFeePaise: _int(j['joining_fee_paise']),
    forexMarkupBps: _int(j['forex_markup_bps']),
    lastVerifiedAt: _date(j['last_verified_at']),
    isDemo: j['is_demo'] == true,
    tags: ((j['tags'] as List?) ?? const []).map((e) => '$e').toList(),
    raw: j,
  );
}

class UserCard {
  UserCard({
    required this.id,
    required this.displayName,
    this.nickname,
    required this.product,
    this.details,
  });
  final int id;
  final String displayName;
  final String? nickname;
  final CardProduct product;
  final CardProduct? details;

  factory UserCard.fromJson(Json j) => UserCard(
    id: _int(j['id']) ?? 0,
    displayName: _str(j['display_name']),
    nickname: j['nickname']?.toString(),
    product: CardProduct.fromJson(
      (j['card_product'] as Map).cast<String, dynamic>(),
    ),
    details: j['details'] is Map
        ? CardProduct.fromJson((j['details'] as Map).cast<String, dynamic>())
        : null,
  );
}

class LoyaltyAccount {
  LoyaltyAccount({
    required this.id,
    required this.programmeId,
    required this.programmeName,
    required this.programmeType,
    this.label,
    this.balancePoints,
    required this.freshness,
    this.balanceAsOf,
    this.expiryDate,
    this.expiringPoints,
    this.expiryReminder = false,
    this.userCardId,
  });
  final int id;
  final int programmeId;
  final String programmeName;
  final String programmeType;
  final String? label;
  final int? balancePoints;

  /// manual | connected | estimated | stale | unavailable
  final String freshness;
  final DateTime? balanceAsOf;
  final DateTime? expiryDate;
  final int? expiringPoints;
  final bool expiryReminder;
  final int? userCardId;

  String get title =>
      (label == null || label!.isEmpty) ? programmeName : label!;

  factory LoyaltyAccount.fromJson(Json j) {
    final p = (j['programme'] as Map?) ?? const {};
    return LoyaltyAccount(
      id: _int(j['id']) ?? 0,
      programmeId: _int(p['id']) ?? 0,
      programmeName: _str(p['name']),
      programmeType: _str(p['type']),
      label: j['label']?.toString(),
      balancePoints: _int(j['balance_points']),
      freshness: _str(j['freshness']),
      balanceAsOf: _date(j['balance_as_of']),
      expiryDate: _date(j['expiry_date']),
      expiringPoints: _int(j['expiring_points']),
      expiryReminder: j['expiry_reminder'] == true,
      userCardId: _int(j['user_card_id']),
    );
  }
}

class Programme {
  Programme({required this.id, required this.name, required this.type});
  final int id;
  final String name;
  final String type;
  factory Programme.fromJson(Json j) => Programme(
    id: _int(j['id']) ?? 0,
    name: _str(j['name']),
    type: _str(j['type']),
  );
}

class TransferRoute {
  TransferRoute({
    required this.id,
    required this.from,
    required this.to,
    required this.toId,
    required this.ratioFrom,
    required this.ratioTo,
  });
  final int id;
  final String from;
  final String to;
  final int toId;
  final int ratioFrom;
  final int ratioTo;
  String get label => '$from → $to ($ratioFrom:$ratioTo)';
  factory TransferRoute.fromJson(Json j) => TransferRoute(
    id: _int(j['id']) ?? 0,
    from: _str((j['from'] as Map?)?['name']),
    to: _str((j['to'] as Map?)?['name']),
    toId: _int((j['to'] as Map?)?['id']) ?? 0,
    ratioFrom: _int(j['ratio_from']) ?? 1,
    ratioTo: _int(j['ratio_to']) ?? 1,
  );
}

class NamedOption {
  NamedOption(this.id, this.name);
  final String id;
  final String name;
}

class CatalogueMeta {
  CatalogueMeta({
    required this.categories,
    required this.merchants,
    required this.paymentMethods,
  });
  final List<NamedOption> categories;
  final List<NamedOption> merchants;
  final List<NamedOption> paymentMethods;

  factory CatalogueMeta.fromJson(Json j) => CatalogueMeta(
    categories: ((j['categories'] as List?) ?? const [])
        .map((e) => NamedOption('${e['id']}', '${e['name']}'))
        .toList(),
    merchants: ((j['merchants'] as List?) ?? const [])
        .map((e) => NamedOption('${e['id']}', '${e['name']}'))
        .toList(),
    paymentMethods: ((j['payment_methods'] as List?) ?? const [])
        .map((e) => NamedOption('${e['key']}', '${e['label']}'))
        .toList(),
  );
}

class Offer {
  Offer({
    required this.id,
    required this.title,
    required this.type,
    this.merchant,
    this.endsAt,
    this.minSpendPaise,
    this.maxBenefitPaise,
    this.lastVerifiedAt,
    this.isSponsored = false,
    this.isDemo = false,
    this.raw = const {},
  });
  final int id;
  final String title;
  final String type;
  final String? merchant;
  final DateTime? endsAt;
  final int? minSpendPaise;
  final int? maxBenefitPaise;
  final DateTime? lastVerifiedAt;
  final bool isSponsored;
  final bool isDemo;
  final Json raw;

  factory Offer.fromJson(Json j) => Offer(
    id: _int(j['id']) ?? 0,
    title: _str(j['title']),
    type: _str(j['type']),
    merchant: j['merchant']?.toString(),
    endsAt: _date(j['ends_at']),
    minSpendPaise: _int(j['min_spend_paise']),
    maxBenefitPaise: _int(j['max_benefit_paise']),
    lastVerifiedAt: _date(j['last_verified_at']),
    isSponsored: j['is_sponsored'] == true,
    isDemo: j['is_demo'] == true,
    raw: j,
  );
}

class GoalProgress {
  GoalProgress({
    required this.percent,
    required this.available,
    required this.target,
    required this.missing,
    required this.programme,
    this.warnings = const [],
    this.missingData = const [],
    this.assumptions = const [],
  });
  final int percent;
  final int available;
  final int target;
  final int missing;
  final String programme;
  final List<String> warnings;
  final List<String> missingData;
  final List<String> assumptions;

  factory GoalProgress.fromJson(Json j) => GoalProgress(
    percent: _int(j['progress_percent']) ?? 0,
    available: _int(j['available_points']) ?? 0,
    target: _int(j['target_points']) ?? 0,
    missing: _int(j['missing_points']) ?? 0,
    programme: _str(j['target_programme']),
    warnings: ((j['warnings'] as List?) ?? const []).map((e) => '$e').toList(),
    missingData: ((j['missing_data'] as List?) ?? const [])
        .map((e) => '$e')
        .toList(),
    assumptions: ((j['assumptions'] as List?) ?? const [])
        .map((e) => '$e')
        .toList(),
  );
}

class TravelGoal {
  TravelGoal({
    required this.id,
    required this.title,
    this.destination,
    this.targetDate,
    this.programmeId,
    this.programmeName,
    required this.targetPoints,
    required this.status,
    this.progress,
    this.accountIds = const [],
  });
  final int id;
  final String title;
  final String? destination;
  final DateTime? targetDate;
  final int? programmeId;
  final String? programmeName;
  final int targetPoints;
  final String status;
  final GoalProgress? progress;
  final List<int> accountIds;

  factory TravelGoal.fromJson(Json j) => TravelGoal(
    id: _int(j['id']) ?? 0,
    title: _str(j['title']),
    destination: j['destination']?.toString(),
    targetDate: _date(j['target_date']),
    programmeId: _int((j['target_programme'] as Map?)?['id']),
    programmeName: (j['target_programme'] as Map?)?['name']?.toString(),
    targetPoints: _int(j['target_points']) ?? 0,
    status: _str(j['status']),
    progress: j['progress'] is Map
        ? GoalProgress.fromJson((j['progress'] as Map).cast<String, dynamic>())
        : null,
    accountIds: ((j['loyalty_account_ids'] as List?) ?? const [])
        .map((e) => _int(e) ?? 0)
        .toList(),
  );
}

class TicketMessage {
  TicketMessage(this.fromSupport, this.body, this.createdAt);
  final bool fromSupport;
  final String body;
  final DateTime? createdAt;
}

class SupportTicket {
  SupportTicket({
    required this.reference,
    required this.subject,
    required this.category,
    required this.status,
    this.messages = const [],
  });
  final String reference;
  final String subject;
  final String category;
  final String status;
  final List<TicketMessage> messages;

  factory SupportTicket.fromJson(Json j) => SupportTicket(
    reference: _str(j['reference']),
    subject: _str(j['subject']),
    category: _str(j['category']),
    status: _str(j['status']),
    messages: ((j['messages'] as List?) ?? const [])
        .map(
          (m) => TicketMessage(
            m['from'] == 'support',
            _str(m['body']),
            _date(m['created_at']),
          ),
        )
        .toList(),
  );
}
