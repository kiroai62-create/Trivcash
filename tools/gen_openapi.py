"""Generates docs/api/openapi.json. Keep in sync with backend/routes/api.php (CI checks route count)."""
import json, pathlib
S = lambda **p: {'type': 'object', **p}
ops = [
 ('/status','get','Capability flags (which integrations are live)','Meta',False,False,None,200),
 ('/auth/register','post','Create an account and get a token','Auth',False,False,S(required=['name','email','password','password_confirmation','accept_terms','device_name'],properties={'name':{'type':'string','maxLength':120},'email':{'type':'string','format':'email'},'password':{'type':'string','minLength':10},'password_confirmation':{'type':'string'},'accept_terms':{'type':'boolean'},'device_name':{'type':'string','maxLength':80}}),201),
 ('/auth/login','post','Sign in. Returns 422 with code mfa_required when an authenticator code is needed','Auth',False,False,S(required=['email','password','device_name'],properties={'email':{'type':'string'},'password':{'type':'string'},'device_name':{'type':'string'},'otp':{'type':'string','description':'TOTP or recovery code'}}),200),
 ('/auth/forgot-password','post','Send a reset link (same response whether or not the account exists)','Auth',False,False,S(required=['email'],properties={'email':{'type':'string'}}),200),
 ('/auth/me','get','Current user','Auth',True,False,None,200),
 ('/auth/logout','post','Revoke the current token','Auth',True,False,None,200),
 ('/auth/logout-all','post','Revoke all tokens and web sessions','Auth',True,False,None,200),
 ('/auth/email/resend','post','Resend verification email','Auth',True,False,None,200),
 ('/catalogue/meta','get','Issuers, networks, categories, merchants, payment methods','Catalogue',True,False,None,200),
 ('/card-products','get','Published card products. Query: q, issuer_id, network, tag, page, per_page (max 100)','Catalogue',True,False,None,200),
 ('/card-products/{id}','get','Card product with published rules, sources and verification dates','Catalogue',True,False,None,200),
 ('/programmes','get','Active reward programmes','Catalogue',True,False,None,200),
 ('/transfer-rules','get','Active points transfer routes','Catalogue',True,False,None,200),
 ('/offers','get','Live, verified offers. Query: type, mine','Catalogue',True,False,None,200),
 ('/offers/{offer}','get','Offer detail with conditions and gift card terms','Catalogue',True,False,None,200),
 ('/profile','get','Profile','Profile',True,True,None,200),
 ('/profile','patch','Update name/city','Profile',True,True,S(properties={'name':{'type':'string'},'city':{'type':['string','null']}}),200),
 ('/profile/password','put','Change password (revokes other tokens)','Profile',True,True,S(required=['current_password','password','password_confirmation'],properties={'current_password':{'type':'string'},'password':{'type':'string'},'password_confirmation':{'type':'string'}}),200),
 ('/profile/sessions','get','Signed-in devices (tokens)','Profile',True,True,None,200),
 ('/profile/sessions/{tokenId}','delete','Revoke a device','Profile',True,True,None,200),
 ('/profile/notification-preferences','put','Email notification preferences','Profile',True,True,S(properties={k:{'type':'boolean'} for k in ['reminders_email','support_email','billing_email','marketing_email','reminders']}),200),
 ('/dashboard','get','Dashboard summary','Dashboard',True,True,None,200),
 ('/cards','get','My cards','Cards',True,True,None,200),
 ('/cards','post','Add a card (product only, never card numbers)','Cards',True,True,S(required=['card_product_id'],properties={'card_product_id':{'type':'integer'},'nickname':{'type':'string','maxLength':60},'statement_day':{'type':'integer','minimum':1,'maximum':31}}),201),
 ('/cards/{card}','get','Card detail','Cards',True,True,None,200),
 ('/cards/{card}','patch','Update nickname/statement day','Cards',True,True,S(properties={'nickname':{'type':'string'},'statement_day':{'type':'integer'}}),200),
 ('/cards/{card}','delete','Remove card','Cards',True,True,None,200),
 ('/loyalty-accounts','get','My points and miles balances','Rewards',True,True,None,200),
 ('/loyalty-accounts','post','Add a manually entered balance','Rewards',True,True,{'$ref':'#/components/schemas/LoyaltyAccountInput'},201),
 ('/loyalty-accounts/{loyalty_account}','get','Balance','Rewards',True,True,None,200),
 ('/loyalty-accounts/{loyalty_account}','put','Update balance (adds a history entry)','Rewards',True,True,{'$ref':'#/components/schemas/LoyaltyAccountInput'},200),
 ('/loyalty-accounts/{loyalty_account}','delete','Delete balance','Rewards',True,True,None,200),
 ('/loyalty-accounts/{id}/history','get','Balance history','Rewards',True,True,None,200),
 ('/comparisons','get','Comparison history','Comparisons',True,True,None,200),
 ('/comparisons','post','Compare my cards for a purchase (same engine and validation as web)','Comparisons',True,True,S(required=['payment_method','user_card_ids'],properties={'amount_paise':{'type':'integer','minimum':1},'amount':{'type':'string','description':'Rupees as a string; alternative to amount_paise'},'payment_method':{'type':'string','enum':['online','in_store','upi_credit','wallet_load','emi']},'spending_category_id':{'type':'integer'},'merchant_id':{'type':'integer'},'international':{'type':'boolean'},'date':{'type':'string','format':'date'},'user_card_ids':{'type':'array','items':{'type':'integer'}},'cap_usage':{'type':'object','additionalProperties':S(properties={'points_used':{'type':'integer'},'cashback_used_paise':{'type':'integer'}})},'include_user_offers':{'type':'boolean'}}),201),
 ('/comparisons/{id}','get','Stored comparison result','Comparisons',True,True,None,200),
 ('/travel/calculations','get','Travel calculation history','Travel',True,True,None,200),
 ('/travel/calculations','post','Cash versus points calculation (manual inputs; no live availability)','Travel',True,True,S(required=['travellers','points_required'],properties={'cash_price_paise':{'type':'integer'},'points_required':{'type':'integer'},'taxes_paise':{'type':'integer'},'travellers':{'type':'integer','minimum':1,'maximum':9},'target_programme_id':{'type':'integer'},'target_balance':{'type':'integer'},'transfer_rule_id':{'type':'integer'},'source_balance':{'type':'integer'},'use_saved_balances':{'type':'boolean'},'cash_rewards_paise':{'type':'integer'},'target_point_value_paise':{'type':'number'},'source_point_value_paise':{'type':'number'},'origin':{'type':'string'},'destination':{'type':'string'}}),201),
 ('/travel/calculations/{id}','get','Stored travel calculation','Travel',True,True,None,200),
 ('/travel-goals','get','Goals with progress','Goals',True,True,None,200),
 ('/travel-goals','post','Create goal','Goals',True,True,{'$ref':'#/components/schemas/GoalInput'},201),
 ('/travel-goals/{travel_goal}','get','Goal','Goals',True,True,None,200),
 ('/travel-goals/{travel_goal}','put','Update goal','Goals',True,True,{'$ref':'#/components/schemas/GoalInput'},200),
 ('/travel-goals/{travel_goal}','delete','Delete goal','Goals',True,True,None,200),
 ('/notifications','get','Notifications','Notifications',True,True,None,200),
 ('/notifications/read-all','post','Mark all as read','Notifications',True,True,None,200),
 ('/subscription','get','Plan, status and server-side entitlements (read-only on mobile)','Subscriptions',True,True,None,200),
 ('/support/tickets','get','My tickets','Support',True,True,None,200),
 ('/support/tickets','post','Open ticket (messages containing card numbers, CVV or OTP are rejected)','Support',True,True,S(required=['category','subject','body'],properties={'category':{'type':'string','enum':['account','cards','rewards','travel','billing','payment','privacy','other']},'subject':{'type':'string'},'body':{'type':'string'}}),201),
 ('/support/tickets/{reference}','get','Ticket with public messages (internal notes never included)','Support',True,True,None,200),
 ('/support/tickets/{reference}/replies','post','Reply','Support',True,True,S(required=['body'],properties={'body':{'type':'string'}}),201),
 ('/privacy/exports','get','My data exports','Privacy',True,True,None,200),
 ('/privacy/exports','post','Request a data export','Privacy',True,True,None,202),
 ('/privacy/exports/{id}/download','get','Download export as ZIP (owner token required)','Privacy',True,True,None,200),
 ('/privacy/deletion','post','Schedule account deletion','Privacy',True,True,S(required=['password','confirm'],properties={'password':{'type':'string'},'confirm':{'type':'string','enum':['DELETE']},'reason':{'type':'string'}}),202),
 ('/privacy/deletion','delete','Cancel pending deletion','Privacy',True,True,None,200),
 ('/assistant','post','Ask the rewards assistant (503 integration_unavailable when not configured)','Assistant',True,True,S(required=['question'],properties={'question':{'type':'string','maxLength':800}}),200),
]
paths = {}
for path, method, summary, tag, auth, verified, body, code in ops:
    op = {'tags': [tag], 'summary': summary, 'security': [{'bearerAuth': []}] if auth else [],
          'responses': {str(code): {'description': 'Success', 'content': {'application/json': {'schema': {'$ref': '#/components/schemas/Envelope'}}}}}}
    if auth:
        op['responses']['401'] = {'$ref': '#/components/responses/Unauthenticated'}
    op['responses']['429'] = {'$ref': '#/components/responses/RateLimited'}
    if verified:
        op['responses']['403'] = {'$ref': '#/components/responses/Forbidden'}
    if '{' in path:
        op['responses']['404'] = {'$ref': '#/components/responses/NotFound'}
        op['parameters'] = [{'name': p.strip('{}'), 'in': 'path', 'required': True, 'schema': {'type': 'string'}} for p in path.split('/') if p.startswith('{')]
    if body is not None:
        op['requestBody'] = {'required': True, 'content': {'application/json': {'schema': body}}}
        op['responses']['422'] = {'$ref': '#/components/responses/ValidationFailed'}
    paths.setdefault(path, {})[method] = op
err = S(required=['message', 'code'], properties={'message': {'type': 'string'}, 'code': {'type': 'string', 'example': 'validation_failed'}, 'errors': {'type': 'object', 'additionalProperties': {'type': 'array', 'items': {'type': 'string'}}}})
spec = {
    'openapi': '3.1.0',
    'info': {'title': 'TrivCash API', 'version': '1.0.0',
             'description': "Versioned REST API used by the TrivCash mobile app. Money is integer paise (INR); points are integers; dates are ISO 8601. Every user record is owner-scoped: another user's IDs return 404."},
    'servers': [{'url': 'https://trivcash.com/api/v1'}, {'url': 'http://localhost:8000/api/v1'}],
    'paths': paths,
    'components': {
        'securitySchemes': {'bearerAuth': {'type': 'http', 'scheme': 'bearer', 'description': 'Sanctum token from /auth/login or /auth/register. Expires after API_TOKEN_TTL_DAYS (default 30).'}},
        'schemas': {
            'Envelope': S(properties={'data': {}, 'meta': S(properties={k: {'type': 'integer'} for k in ['current_page', 'last_page', 'per_page', 'total']})}),
            'Error': err,
            'LoyaltyAccountInput': S(required=['reward_programme_id'], properties={'reward_programme_id': {'type': 'integer'}, 'user_card_id': {'type': ['integer', 'null']}, 'label': {'type': 'string'}, 'balance_points': {'type': 'integer', 'minimum': 0}, 'balance_as_of': {'type': 'string', 'format': 'date'}, 'expiring_points': {'type': 'integer'}, 'expiry_date': {'type': 'string', 'format': 'date'}, 'expiry_reminder': {'type': 'boolean'}, 'note': {'type': 'string'}}),
            'GoalInput': S(required=['title', 'target_programme_id', 'target_points'], properties={'title': {'type': 'string'}, 'destination': {'type': 'string'}, 'target_date': {'type': 'string', 'format': 'date'}, 'target_programme_id': {'type': 'integer'}, 'target_points': {'type': 'integer'}, 'notes': {'type': 'string'}, 'reminder_enabled': {'type': 'boolean'}, 'status': {'type': 'string', 'enum': ['active', 'achieved', 'archived']}, 'loyalty_account_ids': {'type': 'array', 'items': {'type': 'integer'}}}),
        },
        'responses': {k: {'description': d, 'content': {'application/json': {'schema': {'$ref': '#/components/schemas/Error'}}}} for k, d in [
            ('Unauthenticated', 'Missing, expired or revoked token (code: unauthenticated)'),
            ('Forbidden', 'Email not verified, plan limit reached, or account suspended'),
            ('NotFound', 'Not found, or not yours (code: not_found)'),
            ('ValidationFailed', 'Field errors (code: validation_failed)'),
            ('RateLimited', 'Too many requests (code: rate_limited); see Retry-After header')]},
    },
}
out = pathlib.Path(__file__).resolve().parent.parent / 'docs' / 'api' / 'openapi.json'
out.write_text(json.dumps(spec, indent=2, ensure_ascii=False) + '\n')
print(f'{sum(len(v) for v in paths.values())} operations -> {out}')
