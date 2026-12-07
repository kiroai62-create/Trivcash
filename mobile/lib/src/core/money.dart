/// INR formatting for integer paise using Indian digit grouping (12,34,567.89).
String formatPaise(int? paise, {bool showPaise = true}) {
  if (paise == null) return '—';
  final negative = paise < 0;
  final abs = paise.abs();
  var rupees = (abs ~/ 100).toString();
  final fraction = (abs % 100).toString().padLeft(2, '0');
  if (rupees.length > 3) {
    final last3 = rupees.substring(rupees.length - 3);
    var rest = rupees.substring(0, rupees.length - 3);
    final parts = <String>[];
    while (rest.length > 2) {
      parts.insert(0, rest.substring(rest.length - 2));
      rest = rest.substring(0, rest.length - 2);
    }
    if (rest.isNotEmpty) parts.insert(0, rest);
    rupees = '${parts.join(',')},$last3';
  }
  final out = '₹$rupees${showPaise || fraction != '00' ? '.$fraction' : ''}';
  return negative ? '-$out' : out;
}

/// Parses "1,499.50" into paise. Returns null for invalid input.
int? parseRupees(String input) {
  final clean = input.replaceAll(RegExp(r'[,\s₹]'), '');
  if (!RegExp(r'^\d{1,11}(\.\d{1,2})?$').hasMatch(clean)) return null;
  final parts = clean.split('.');
  final rupees = int.parse(parts[0]);
  final frac = parts.length > 1 ? int.parse(parts[1].padRight(2, '0')) : 0;
  return rupees * 100 + frac;
}

String formatPoints(int? points) {
  if (points == null) return '—';
  final s = points.abs().toString();
  final buf = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) buf.write(',');
    buf.write(s[i]);
  }
  return points < 0 ? '-$buf' : buf.toString();
}

String formatBps(int? bps) {
  if (bps == null) return '—';
  final v = bps / 100;
  return '${v.toStringAsFixed(2).replaceAll(RegExp(r'\.?0+$'), '')}%';
}
