# Compliance review items and external blockers

TrivCash makes no claim of legal compliance, certification (PCI DSS, ISO 27001, SOC 2) or regulatory approval. The items below need professional review or third-party agreements before launch or before enabling the related feature.

## Needs legal review before launch

| Item | Why | Who |
|---|---|---|
| Privacy policy, terms, disclaimer, affiliate disclosure | Drafts written for this build; must match actual practices and the Digital Personal Data Protection Act, 2023 and its Rules (consent notices, grievance redressal, children's data, data principal rights, breach notification) | Privacy lawyer |
| Consent notices and language | DPDP requires clear itemised notices; consider Hindi and other languages for notices | Privacy lawyer |
| Grievance officer / contact details | Required under DPDP Rules and IT Rules for intermediaries | Legal |
| Breach response | CERT-In directions require reporting certain incidents within short deadlines; DPDP requires notifying the Board and affected users | Security lead + legal |
| Use of bank and card trademarks and published terms | Displaying names and summarising terms; get guidance on fair use and partner approval | IP lawyer |
| Affiliate/sponsored arrangements | Disclosure wording and any ASCI influencer/advertising guidelines | Legal |
| Financial promotion boundaries | Make sure copy stays "information", not advice or solicitation for credit; RBI guidance on credit card marketing applies to issuers and their agents | Fintech lawyer |
| GST on subscriptions | Rate, invoices and place-of-supply rules | Tax adviser |

## Needs a partner agreement or licence (feature disabled until then)

| Feature | Blocker |
|---|---|
| Live flight and hotel prices | Commercial API agreement; data licensing |
| Award seat / hotel award availability | Licensed data source; scraping airline or hotel sites is not acceptable |
| Card or loyalty balance sync | Partnership with issuers/programmes or a regulated aggregator; explicit consent; security assessment |
| Bill payments | BBPS-authorised partner; payment compliance |
| Credit score | Credit information company agreement; consent and purpose limitation |
| Insurance | IRDAI-registered insurer/intermediary; disclosures |
| Lending | RBI-regulated entity; digital lending guidelines (key fact statements, disclosures, no automatic access to contacts/media) |
| Gift card sale | Authorised PPI issuer/distributor; hosted payment; refund handling |
| SMS | DLT registration with telecom operators |
| Push | Firebase/APNs accounts |
| Paid subscriptions (web) | Razorpay account with KYC; test-mode verification |
| Paid subscriptions (mobile) | Store billing integration and policy review |

## Data accuracy

The shipped catalogue is **fictional demo data**. Before launch your team must:
1. Enter real issuers, card products and programmes from official sources.
2. Enter each reward rule with its source and verification date and have a second person publish it.
3. Decide, document and source any reference value per point (or leave it blank).
4. Set up a re-verification cadence (the freshness dashboard flags anything older than 90 days).
5. Remove demo data (`php artisan trivcash:demo --remove`).

## Security assessments recommended

- Independent penetration test (web, API, admin panel, mobile).
- Mobile app security review against OWASP MASVS.
- Review of hosting, secrets management, backups and access control.
