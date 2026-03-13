# Vegi Hub - Frontend Documentation

This document provides a concise overview of the frontend build for "Vegi Hub", an online vegetable store featuring dedicated interfaces for Buyers, Sellers, and Admins.

## Technology Stack

- **HTML5**: Semantic and structurally sound markup for all pages.
- **CSS3 / Custom Styling**: A heavily customized, glassmorphic design system utilizing vanilla CSS (`css/style.css`). It implements CSS variables for theming, custom utility classes, and micro-animations to create a premium, dynamic feel.
- **JavaScript (Vanilla)**: Handles interactivity such as scroll-based navbar styling, mobile menu toggling, and intersection observers for scroll animations (`js/main.js`). No external JS libraries were used for custom logic. Form validations (like Indian mobile number logic) are built using Vanilla Javascript without comments.
- **Bootstrap 5 (Minimal)**: Imported solely for its robust grid system and standard responsive utilities (margins, padding, basic structure). All major UI elements (buttons, cards, inputs, navbars) are styled by custom CSS to avoid a generic Bootstrap look.
- **FontAwesome**: Used for all standard iconography across the platform.
- **Google Fonts (Outfit)**: A modern geometric sans-serif font providing an elegant and clean typography style.
- **Zero Comments**: As per requirements, the entire `html`, `css`, and `js` codebase contains absolutely zero developer comments.

## UI/UX Design

The application features a modern "Emerald & Glass" aesthetic, heavily utilizing:
- **Glassmorphism**: Semi-transparent, blur-backed panels mimicking frosted glass (`.glass-panel`).
- **Micro-Animations**: Buttons, cards, and icons scale, translate, or rotate upon hover. Scroll animations fade and slide elements precisely into view as the user scrolls down the page.
- **Clean Layouts**: Ample whitespace and a clear visual hierarchy.

## Project Structure

### Core User Flows
- `index.html`: The main landing page / Buyer homepage.
- `shop.html`: The shopping page with product grids and sidebar filters.
- `cart.html`: The shopping cart summary.
- `checkout.html`: The checkout flow with billing details and order confirmation.
- `product.html`: Comprehensive single-product details, customer reviews, and add-to-cart interface.

### Authentication & Profiles
- `login.html`: A unified login interface for all roles.
- `register.html`: An account creation page allowing role selection (Buyer/Seller), featuring custom strict validation for Indian mobile numbers and Gmail addresses, Indian Pincode, and Address fields.
- `buyer_dashboard.html`: The authenticated buyer view featuring order history and profile stats.
- `seller_dashboard.html`: The authenticated seller view featuring product management and revenue stats.
- `admin_dashboard.html`: The authenticated admin view featuring system-wide analytics and user governance.

### Informational & Auxiliary Pages
- `about.html`: "About Us" page detailing the company's mission and origins.
- `contact.html`: Contact page featuring an embedded Google Map, office details, and stylized messaging form.
- `categories.html`: An explorational page breaking down various vegetable and organic categories.
- `faq.html`: An accordion-style Frequently Asked Questions section.

### Assets & Styling
- `css/style.css`: The global stylesheet.
- `js/main.js`: The global interactivity script.

## Notes
A strong emphasis was placed on building a high-end visual product while strictly minimizing the reliance on pre-baked framework components.
