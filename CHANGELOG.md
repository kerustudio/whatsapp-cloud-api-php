# Changelog

All notable changes to `kerustudio/whatsapp-cloud-api-php` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased](https://github.com/kerustudio/whatsapp-cloud-api-php/compare/v0.1.0...HEAD)

## [v0.1.0](https://github.com/kerustudio/whatsapp-cloud-api-php/releases/tag/v0.1.0) - 2026-12-16

### Added

- `WhatsApp::client()` and a `Factory` for the access token, phone number ID, business account ID, app ID, Graph API version (v27.0 by default), any PSR-18 client and extra headers.
- Immutable message builders that check Meta's rules before sending: text, image, video, audio, document, sticker, location, contacts, reactions (and their removal), pins and templates.
- Interactive messages: reply buttons, lists, call-to-action links, media carousels, flows, location and contact info requests, catalog, product, product list and product carousel messages, address messages, call permission requests, and order details and order status messages.
- Recipients by phone number, business-scoped user ID (BSUID) or parent BSUID, and groups, with messages groups don't accept refused before sending.
- Media upload, lookup, deletion and download with hash checking, including media straight from a webhook message; resumable uploads for template media and profile pictures.
- Template sending with named and positional parameters, currency, date-time, media, location and product values, buttons, one-time passwords, limited-time offers, carousels, order details and Brazil's payment requests.
- Template definitions checked against Meta's component rules, and template management: list, retrieve, create, edit and delete by name, ID or in bulk.
- The Template Library: searching it and creating templates from it. Comparing templates by block rate, archiving and unarchiving, migrating between accounts, template groups, and turning off button click tracking.
- Webhook verification, signature checking and parsing into typed messages, statuses, payment updates, group events and account events (templates, phone numbers, usernames, flows, payment configurations, account updates and alerts, review decisions, business limits, two-step verification, multi-partner solutions, marketing preferences and Click to WhatsApp automatic events).
- WhatsApp Business app webhooks: message echoes, chat history with its media, and contact syncs.
- `Change::updates()` and `Change::phoneNumberId()`, telling which business phone number each update came to.
- A `dedupeKey()` on every webhook update for skipping Meta's duplicates, and the time on account events.
- A `Router` with composable `Filter`s for text, patterns with named captures, buttons, list replies, flows by token, media, orders, reactions, statuses, payments and update classes, narrowed by chat and sender.
- A Flow JSON builder for versions 6.0 to 7.3 with typed screens, components, actions and expressions, and flow management: create, clone, update, preview, publish, deprecate, delete, migrate and health; the business public key for flow endpoints.
- Groups: create, retrieve, update, picture, invite links, participants, join requests and deletion.
- Blocking users, the business username, the contact book, the phone number's registration, verification, health and conversational components, and the business profile.
- Commerce settings and call permission lookups.
- Calling: call settings (hours, holidays, icons, callback permission, permission mode, codecs, voicemail and SIP), placing, pre-accepting, accepting, rejecting and ending calls with recording and transcription, the `calls` webhook events, call button messages and template buttons, `wa.me/call` links, transcripts, voicemail announcements and calling exceptions.
- Payments in India and Brazil: orders with computed totals, every payment method Meta documents, payment lookups and refunds in India, and payment configurations.
- Analytics: messages, pricing with volume tiers, calls, templates and template groups with clicks, costs and conversions, and groups; confirming template analytics.
- The Marketing Messages API: sending marketing templates with a product policy, activity sharing and a bid multiplier; account settings and turning marketing templates off on Cloud API; automatic creative optimizations per template or account; template max prices with country multipliers; reach estimates; and link click and landing page view webhooks.
- Phone number and account extras: display name requests, webhook callback overrides for a number or a business account, webhook subscriptions, message QR codes, Official Business Account requests, India's compliance information, payload encryption settings and encrypted sends, the business account's details, activity history and scheduled campaigns, and Click to WhatsApp welcome message sequences.
- A partner client for Tech Providers and Solution Partners (`WhatsApp::partner()`, `Factory::makePartner()`, with `withAppSecret()` and `withBusinessId()`): Embedded Signup code exchange, token details and session messages; owned and client business accounts, their assigned and system users; adding phone numbers to customer accounts; pre-verified phone numbers and their sharing; multi-partner solutions, their deactivation and customer tokens; migration intents onto and off solutions; lines of credit; Marketing Messages Lite onboarding for connected client businesses; and message history with its delivery events.
- Typed exceptions for the Graph API errors worth handling on their own, and webhook errors convertible to the same exceptions.
- A `Retryable` marker on the errors a later retry can get past: rate limits, throughput, temporary outages and network failures.
- `Testing\ClientFake` with assertions, `Testing\Partners\PartnerClientFake`, and a fake for every resource that follows Meta's rules.
- Guides for every part of the package in `docs/`.
