"""Illustrative TrivCash financial model. Every input is an assumption, not a forecast.
Run: python3 pitch/model.py  -> prints the table used in the deck and writes model.json."""
import json, pathlib
A = {
    'registered_users_eoy': [50_000, 250_000, 800_000],
    'paid_conversion_eoy': [0.025, 0.035, 0.045],
    'subscription_price_inr': 999,            # per year, ex-GST, illustrative
    'card_referral_rate': [0.005, 0.010, 0.012],  # approved cards per registered user per year
    'referral_payout_inr': 1500,              # per approved card, illustrative
    'partner_commissions_inr': [0, 1_000_000, 6_000_000],  # gift cards / travel, needs partners
    'team_cost_inr': [7_200_000, 15_600_000, 27_600_000],
    'marketing_inr': [3_000_000, 6_000_000, 12_000_000],
    'infra_tools_inr': [1_200_000, 2_400_000, 4_800_000],
    'compliance_legal_inr': [1_000_000, 1_200_000, 1_800_000],
}
rows = []
prev_paid = 0
for y in range(3):
    users = A['registered_users_eoy'][y]
    paid = round(users * A['paid_conversion_eoy'][y])
    avg_paid = (prev_paid + paid) / 2
    subs = avg_paid * A['subscription_price_inr']
    prev_users = A['registered_users_eoy'][y - 1] if y else 0
    referrals = round(((prev_users + users) / 2) * A['card_referral_rate'][y])
    ref_rev = referrals * A['referral_payout_inr']
    partner = A['partner_commissions_inr'][y]
    revenue = subs + ref_rev + partner
    cost = A['team_cost_inr'][y] + A['marketing_inr'][y] + A['infra_tools_inr'][y] + A['compliance_legal_inr'][y]
    rows.append(dict(year=y + 1, users=users, paid=paid, subs=subs, referrals=referrals, ref_rev=ref_rev, partner=partner,
                     revenue=revenue, cost=cost, net=revenue - cost))
    prev_paid = paid
cr = lambda v: f"₹{v/1e7:.2f} Cr"
for r in rows:
    print(r['year'], r['users'], r['paid'], cr(r['subs']), r['referrals'], cr(r['ref_rev']), cr(r['partner']), cr(r['revenue']), cr(r['cost']), cr(r['net']))
burn18 = -(rows[0]['net'] + rows[1]['net'] / 2)
print('18-month net burn', cr(burn18))
pathlib.Path(__file__).with_name('model.json').write_text(json.dumps({'assumptions': A, 'years': rows, 'burn_18m': burn18}, indent=2))
