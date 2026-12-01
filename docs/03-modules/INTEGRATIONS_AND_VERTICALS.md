# Integrations and configurable verticals

## Integrations
Payment gateways, maps/geocoding, SMS, email, push notifications (including Firebase), object storage, analytics scripts, search, accounting/export, shipping/3PL, webhooks, external APIs, websocket realtime, and optional AI setup configuration.

Platform panel System Management must cover (reference IA):
- 3rd Party & Configurations → 3rd Party, Firebase Notification, Payment Setup, Analytics Script, AI Setup
- Language Setup, Login Setup, Email Template, Page Meta Data, App Settings, Websocket
- Addon Activation, Notification Channels, Clean Database, System Addons

AI Setup is configuration-only in launch scope; autonomous AI decisions that affect money or eligibility remain out of scope until approved.

## Business modules (verticals)
Platform panel Module Setup + Modules context switcher drive which vertical capabilities are active (reference examples: Ecommerce, Food, Parcel, Electronics & Home, Household, Beauty & Cosmetics, Pharmacy & Wellness, Supermarket/Grocery).

Support configurable vertical capabilities without scattering `if vertical == ...` logic across the codebase. Define capability/configuration schemas and extension points.

Potential verticals: general retail, grocery, food, pharmacy, fashion, electronics, parcel/courier and services. Regulated verticals require jurisdiction-specific legal/compliance review before launch.
