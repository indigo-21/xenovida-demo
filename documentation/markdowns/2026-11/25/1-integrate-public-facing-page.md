# Apply Website Theme Across Application and Integrate Public-Facing Pages

I have created a website design and theme assets under:

```text
/documentation/theme/*
```

Please review all files within this directory and use them as the primary design reference for the application. The goal is to modernize the UI and provide a consistent, user-friendly experience across both the public website and authenticated application areas.

---

## Apply Theme to Entire Application

Please integrate the theme assets located in:

```text
/documentation/theme/css
/documentation/theme/js
```

and ensure the application's overall design aligns with the styling, layout, components, and user experience defined in these files.

### Scope

Apply the design consistently across all major areas of the application, including but not limited to:

- Login Page
- Dashboard
- Navigation
- Sidebar
- Header
- Tables
- Forms
- Cards
- Modals
- Buttons
- Filters
- Pagination
- Billing Pages
- Patient Pages
- Client Pages
- Administration Pages

### Requirements

- Preserve all existing functionality and workflows.
- Update only the presentation layer where appropriate.
- Reuse the theme's existing CSS and JavaScript assets whenever possible.
- Avoid duplicating styles that already exist within the theme.
- Ensure responsive behavior for desktop, tablet, and mobile devices.
- Maintain accessibility, readability, and usability throughout the application.
- Keep the implementation consistent with the current Laravel Blade architecture.

---

# Public Website Pages

I have created a public pages directory under:

```text
/resources/views/public/
```

Please use this location for all publicly accessible website pages.

### Initial Pages to Create

For now, implement the following pages:

```text
/resources/views/public/index.blade.php
/resources/views/public/athletes.blade.php
```

### Requirements

- Follow the visual design defined in `/documentation/theme/*`.
- Reuse common layouts, components, styles, and scripts where appropriate.
- Create a consistent public-facing experience that matches the theme design.
- Ensure pages are fully responsive and optimized for modern browsers.

---

# Login Page / My Account Integration

Please note that within the website navigation there is a menu item labeled:

```text
My Account
```

This menu item should direct users to the application's login page.

### Design Reference

Use the following page as a UI and UX reference for the login experience:

```text
https://prepkitchen.co.uk/login
```

### Implementation Requirements

- Replicate the overall design style, layout structure, spacing, and user experience of the reference page as closely as possible.
- Adapt the design to fit our application's branding and theme assets.
- Continue using the application's existing authentication logic and login workflow.
- Do not replace or modify the current authentication process.
- Only modernize and improve the user interface.

### Login Functionality

The login page must continue to support the existing:

- Authentication controllers
- Validation rules
- Login routes
- Session handling
- Permission and role workflows
- Redirect behavior after login

---

# Architecture Requirements

Before implementing any UI changes:

1. Review all files under:
   ```text
   /documentation/theme/*
   ```
2. Identify reusable:
   - Layouts
   - Components
   - CSS styles
   - JavaScript behaviors
   - Navigation patterns
   - Visual elements
3. Create reusable Blade components and layouts wherever appropriate to avoid duplicated code.
4. Ensure future pages can easily adopt the same theme structure.

---

# Expected Result

After implementation:

1. The entire application follows the design language defined in `/documentation/theme/*`.
2. The UI is modern, clean, responsive, and user-friendly.
3. Public website pages are available under:
   - `index.blade.php`
   - `athletes.blade.php`
4. The public website and authenticated application share a consistent visual identity.
5. The **My Account** navigation item directs users to the Login page.
6. The Login page adopts the design style of the provided reference while retaining the application's existing authentication workflow.
7. Existing functionality remains fully operational and unaffected by the UI redesign.
8. The implementation follows existing Laravel, Blade, and project architecture standards.