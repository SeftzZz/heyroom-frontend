# Dummy member data

- members.json: sample profiles and a public test-account password hash.
- member-bookings.json: sample historical bookings.
- loyalty.json: sample tiers, benefits, points and completed-night counts.
- auth-config.json: demo mode plus optional Google Client ID/backend verification endpoint.

The frontend seeds this JSON into localStorage on its first visit. Registering, editing a profile and saving a booking update browser storage only; they do not write to these JSON files or synchronize across devices. Login session and booking drafts use sessionStorage and expire after 24 hours.

Manual demo login: member@heyroom.test / Heyroom123!

Passwords for browser-created demo users are PBKDF2 hashed. This is still a client-side prototype, not production authentication or an authorization boundary. Use test credentials only.

Google demo is explicitly simulated and does not authenticate a Google account. Real Google Sign-In needs a Web OAuth Client ID, authorized origins, and a same-origin backend verification endpoint. The adapter expects POST {credential} and a response {user:{id,name,email}} after the backend verifies signature, audience, issuer, and expiry. Do not enable the adapter without implementing that backend. No OAuth secret belongs in this static JSON.

New bookings are pending-demo, never paid, and earn zero points. Points from loyalty.json are examples only. Changing booking dates clears the current draft (room choices, guests, breakfast, promo, and contact information); it does not delete already saved booking history or member profiles.
