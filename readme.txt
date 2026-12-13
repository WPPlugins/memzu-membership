=== Memzu – Membership, User Registration & Login ===
Contributors: plugsbe
Tags: membership, user registration, login form, content restriction, paywall
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Membership plugin with a drag-and-drop registration and login form builder, member accounts, free and paid plans with PayPal, and content restriction.

== Description ==

**Memzu turns your WordPress site into a members site in a few minutes.** Design your sign-up and login forms in a drag-and-drop builder, sell free and one-time membership plans with PayPal, lock posts and pages for members, and give every member their own account page. Everything runs from one clean, fast admin app.

There are no transaction fees from Memzu and no limits on the number of members, plans or forms.

[Live demo](https://demo.plugsbe.com/memzu-membership/) | [Documentation](https://docs.plugsbe.com/memzu-membership/) | [Support](https://wordpress.org/support/plugin/memzu-membership/) | [Memzu Pro](https://plugsbe.com/products/memzu-membership/)

= Who is Memzu for? =

* Course creators, coaches and communities who want a members-only area
* Clubs, associations and nonprofits that take yearly fees
* Publishers and bloggers who want a paywall or a free sign-up wall
* Agencies and SaaS sites that need good-looking custom login and registration pages
* Any site that needs front-end user registration and login without sending people to wp-login.php

= How it works =

1. Activate Memzu. It creates the login, registration, account, plans and checkout pages for you.
2. Pick a template and change it in the builder: fields, colors, layout and background.
3. Create your plans, free or paid, and choose what each plan unlocks.
4. Lock content with the "Who can see this?" box or with site-wide rules.

= Registration and login form builder =

* Full-screen drag-and-drop builder for sign-up and login forms with a live, pixel-identical preview
* 16 field types: username, email, password and confirmation, first and last name, display name, website, bio, profile photo, membership plan picker, short text, paragraph and phone
* Six themes (Clean, Soft, Glass, Bold, Minimal, Midnight), accent color, corner radius, spacing, width, label style (above, floating, hidden), field size and button width
* Layouts: card, split (brand panel left or right) and banner, with four brand panel styles
* Backgrounds: soft, aurora, mesh, grid, night, sunset (animated), or your own color, gradient or photo
* Three ways to show a form: only the form inside your theme's page, full page edge to edge, or full page on a background. Your theme's header, menu and footer always stay as they are
* 2 ready-made template sets, each with a matching login form and sign-up form: Essential (any website) and Launch (SaaS & software)
* Desktop, tablet and phone preview, undo/redo, keyboard shortcuts
* Nothing is saved until you press Save. Leaving the builder asks whether to keep a draft or discard it; drafts are never shown to visitors
* Pages screen: choose the page for login, sign-up, account, pricing and checkout, with a live status for each — Memzu inserts or swaps the shortcode for you

= User registration =

* Approve new users instantly, require email confirmation, require admin approval, or both
* Live username and email availability with username suggestions
* Password strength meter with a live checklist and a minimum strength setting
* Too-fast submission check and rate limits against bots
* Default role per site or per form (roles that can manage the site are never assigned)
* Auto login and redirect after sign-up

= Custom login page and security =

* Login with username, email or both
* Lost and reset password on your own pages
* Failed-login limits with timed lockouts (also protects wp-login.php)
* Redirect after login and logout
* Optional: send wp-login.php visitors to your login page, hide the admin bar, keep members out of wp-admin

= Member account page =

* Overview with a tilting digital membership card, days left and profile completeness ring
* Edit profile with photo upload, change password, log out other devices
* Memberships: renew, cancel, switch plans
* Payment history with printable invoices
* Privacy: download data and delete account (instantly or by request)

= Membership plans and payments =

* Unlimited free and one-time plans, for life or a fixed length such as one year
* PayPal checkout, with no extra fee from Memzu
* Plan colors, featured plan, hidden plans, role per plan
* Upgrade and downgrade between plans, or let members hold several plans at once
* Expiry reminders and a grace period
* Invoice numbering, company details, refunds

= Content restriction and paywall =

* "Who can see this?" box on every post, page and public post type
* Global rules: lock a post type, a category or tag, a URL section or the whole site
* Access by logged-in status, plans, roles, or logged-out visitors only
* Teaser with fade-out and a join box, or a redirect
* Partial restriction with the [memzu_restrict] shortcode
* Menu item visibility, hidden comments, safe RSS feeds and REST API

= Works with your other plugins =

* Members are normal WordPress users with normal passwords, so WooCommerce, course, forum and other plugins see them right away
* Core "user_register" and "wp_login" hooks run as usual, plus memzu_user_registered for developers
* Send members anywhere after login — WooCommerce My Account, a course dashboard or any page
* Other plugins' "Log in" links can open your Memzu login page and bring the member back afterwards
* Messages from security and two-factor plugins are shown on the Memzu login form

= Admin app =

* Dashboard with revenue and sign-up chart, plan distribution and a setup checklist
* Members table with search, filters, bulk actions and CSV export
* Member drawer: profile, memberships (give, extend, cancel), payments, activity timeline and private notes
* Action Center: one queue for approvals, unconfirmed emails and deletion requests, with keyboard shortcuts
* Command palette (⌘K / Ctrl K) to jump anywhere or find members, plans and invoices
* Editable email templates with variables, live preview and test sending
* Activity log of everything members do

= Shortcodes and blocks =

[memzu_register id=""], [memzu_login id=""], [memzu_account], [memzu_plans], [memzu_checkout], [memzu_restrict]…[/memzu_restrict], [memzu_user field=""], [memzu_logout]. Every screen is also available as a block.

= Memzu Pro =

[Memzu Pro](https://plugsbe.com/products/memzu-membership/) is a separate, paid version that adds:

**Payments and billing**

* Stripe: cards, Apple Pay and Google Pay on Stripe's secure checkout
* Recurring monthly or yearly plans that Stripe renews automatically; members cancel from their account and keep access until the period ends
* Bank transfer, confirmed with one click in the Action Center
* Free trials, signup fees, discount codes and tax

**Login and security**

* "Continue with Google" and "Continue with Facebook"
* Two-step login with an authenticator app or email codes, plus backup codes; can be required for chosen roles
* reCAPTCHA, hCaptcha, Cloudflare Turnstile, math question, honeypot, email domain rules and invite codes
* Login redirect per role

**Forms and templates**

* 21 more field types, including dropdown, checkbox, terms & consent, heading, text block, divider, date, country, picture choice, rating and file upload
* Multi-step forms with a progress bar, and conditional logic
* 11 more industry template sets: Academy, Studio, Care, Estate, Boutique, Cause, Editorial, Creator, Summit, Advisor and Talent

**Community, content and insights**

* Member directory and public profiles ([memzu_members], [memzu_profile])
* Drip content with a countdown
* Form funnel analytics, revenue numbers (MRR, trials, cancellations) and CSV member import
* WooCommerce billing details filled in from the sign-up form

== External services ==

Memzu's member features work without any external service. These services are used only in the cases described:

**Freemius** — licensing and the Pro upgrade, by Freemius, Inc. If you choose "Allow & Continue" on the opt-in screen, your site URL, WordPress and PHP versions, plugin version, your name and email address and the site language are sent to Freemius; if you choose "Skip", nothing is sent. Opening Memzu → Pricing loads the plans from Freemius, and checkout for Memzu Pro is served by Freemius. If you activate a Pro licence, the licence is checked with Freemius. [Terms](https://freemius.com/terms/), [Privacy policy](https://freemius.com/privacy/).

**YouTube** — short demo videos of Memzu Pro on the Go Pro screen in the admin. A video loads from youtube-nocookie.com only when you click "Watch demo"; until then nothing is requested from YouTube. YouTube then receives your IP address and browser details. [Terms](https://www.youtube.com/t/terms), [Privacy policy](https://policies.google.com/privacy).

**PayPal** — processes PayPal payments, only when you switch PayPal on in Memzu → Settings → Payments and add your API keys. When a member pays with PayPal, Memzu sends PayPal the plan name, amount, currency and invoice number to create and capture an order. [Terms](https://www.paypal.com/legalhub/useragreement-full), [Privacy policy](https://www.paypal.com/myaccount/privacy/privacyhub).

== Installation ==

1. In your WordPress admin, go to Plugins → Add New, search for "Memzu" and click Install Now, then Activate. Or upload the plugin folder to /wp-content/plugins/ and activate it.
2. Memzu creates the login, registration, account, plans and checkout pages for you.
3. Open Memzu in the admin menu and follow the "Get set up" checklist.

The [documentation](https://docs.plugsbe.com/memzu-membership/) has step-by-step guides for every screen.

== Frequently Asked Questions ==

= Is Memzu free? =

Yes. The plugin on WordPress.org is free, with no limit on members, plans or forms, and it includes PayPal payments and content restriction. [Memzu Pro](https://plugsbe.com/products/memzu-membership/) is a separate, paid version for Stripe, recurring plans and the other features listed above.

= How do I create a membership site with Memzu? =

Activate Memzu, follow the "Get set up" checklist, create a plan under Memzu → Plans, then choose who can see each post or page in its "Who can see this?" box. Visitors join on your sign-up page and get access right away.

= Can I make a custom registration form and login page? =

Yes. The drag-and-drop builder lets you add and arrange fields, pick a theme, layout and background, and preview the form on desktop, tablet and phone. Memzu puts the form on your own page, so visitors never see wp-login.php unless you want them to.

= How do I restrict content to logged-in users or members? =

Open any post or page and use the "Who can see this?" box, or add a rule in Memzu → Content access to lock a whole post type, category, tag, URL section or the entire site. You can show a teaser and a join box, or redirect visitors.

= Do I need PayPal? =

No. Free plans and plans you give to members yourself work without any payment provider.

= Does Memzu take a fee from my sales? =

No. Memzu adds no fee to any payment. PayPal charges its own usual fees.

= Can members renew a plan that ends? =

Yes. Before a fixed-length plan ends, members get a reminder email with a renewal link. Recurring plans that renew automatically are part of Memzu Pro.

= Does Memzu work with WooCommerce and course plugins? =

Yes. Members are normal WordPress users, so WooCommerce, LMS, forum and other plugins see them right away. You can also send members to WooCommerce My Account or a course dashboard after login.

= Can I keep using wp-login.php? =

Yes. Replacing it is optional, and logout and password-reset links always keep working.

= Does Memzu help with privacy requests? =

Members can download their data and delete their account from their account page, instantly or by request, and Memzu connects to the WordPress personal data export and erase tools.

= Where is member data stored? =

In your own database: WordPress users and user meta, plus Memzu tables for plans, memberships, payments, form data and the activity log. Member data is not sent anywhere unless you switch on PayPal. See External services for the Freemius opt-in and the YouTube demo videos.

= Where can I get help? =

Read the [documentation](https://docs.plugsbe.com/memzu-membership/) or open a topic in the [support forum](https://wordpress.org/support/plugin/memzu-membership/). You can try everything first on the [live demo](https://demo.plugsbe.com/memzu-membership/).

== Screenshots ==

1. Sign-up and login pages that match your brand: the Launch template on a full page, with live email checking.
2. The drag-and-drop form builder: add fields, reorder them and edit labels with a live preview.
3. Free designs: six themes, card, split and banner layouts, and animated backgrounds such as Aurora and Sunset.
4. Style panel: theme, accent color, corners, labels and where the form sits on the page.
5. Template sets: each one creates a matching login and sign-up form, ready to edit.
6. Login, sign-up, plans and the member account on a phone.
7. Free and paid membership plans, the pricing page and PayPal checkout.
8. Content restriction: the "Who can see this?" box, the teaser and join box visitors see, and site-wide rules.
9. The member account page with a digital membership card, membership details and privacy tools.
10. Members screen with the member drawer: profile, memberships, payments, activity and notes.
11. Dashboard with sign-ups, revenue and a setup checklist.
12. Command palette to find members and invoices, and editable email templates.
13. Registration settings: approval, email confirmation, default role and redirects.
14. Memzu Pro: 11 more industry template sets.
15. Memzu Pro: recurring plans with trials, Google and Facebook login, and Stripe checkout.
16. Memzu Pro: multi-step forms and the member directory.

== Credits ==

* Motion 11.18.2 (https://motion.dev), MIT license — animations. The file resources/vendor/motion/motion.js is the library's published minified build; its readable source is at https://github.com/motiondivision/motion.

= Source code =

All of Memzu's own JavaScript and CSS ships unminified in the resources folder, so you can read and change it directly. No build step is needed.

== Changelog ==

= 1.0.0 =
* First release.
