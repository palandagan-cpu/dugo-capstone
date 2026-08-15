---
name: DUGO
description: Unified digital gateway for blood operations
---

<!-- SEED: re-run /impeccable document once there's code to capture the actual tokens and components. -->

# Design System: DUGO

## 1. Overview

**Creative North Star: "The Operational Lifeline"**

DUGO's design philosophy merges the speed and structure of best-in-class operational tools with the approachable humanity needed for public health. The system relies on a restrained palette where color conveys critical meaning, paired with responsive motion that confirms actions without resorting to theatrics. It borrows the data hierarchy of Stripe, the navigation speed of Linear, and the soft, medical-adjacent approachability of Apple Health. 

It explicitly rejects the dense, cluttered feel of legacy government health portals or plain CRUD admin panels. The interface should disappear into the task, allowing field staff, donors, and administrators to focus on the real-world operation.

**Key Characteristics:**
- Restrained color where crimson red is reserved for identity, action, and urgency
- Warm humanist-geometric typography for readability
- Responsive, feedback-driven motion that builds trust
- Highly structured data hierarchy and compact controls

## 2. Colors

The color palette is built on soft white, warm off-white, pale rose, and neutral gray surfaces, punctuated by a highly deliberate crimson red.

### Primary
- **Crimson Red** ([to be resolved during implementation]): Used strictly for identity, primary actions, alerts, critical inventory, and urgent request states.

### Neutral
- **Warm Off-Whites & Grays** ([to be resolved during implementation]): The foundation for most surfaces, ensuring the interface remains calm and operational.

**The Restrained Rule.** The primary accent (red) is used on ≤10% of any given screen. Because the UI leans red-heavy by nature of the domain, red saturation must be reduced in admin and data-heavy views so that red retains its meaning for critical alerts.

## 3. Typography

**Display Font:** [font pairing to be chosen at implementation]
**Body Font:** [font pairing to be chosen at implementation]

**Character:** A single warm humanist-geometric sans family that feels modern and highly readable, not decorative.

### Hierarchy
- **Display** ([weight], [size/clamp], [line-height]): [To be resolved]
- **Headline** ([weight], [size], [line-height]): [To be resolved]
- **Title** ([weight], [size], [line-height]): [To be resolved]
- **Body** ([weight], [size], [line-height]): [To be resolved]
- **Label** ([weight], [size], [letter-spacing]): [To be resolved]

**The Single Sans Rule.** Use one clean sans family consistently across the landing page, forms, dashboards, tables, and mobile views.

## 4. Elevation

The system is flat by default, relying on tonal layering rather than heavy shadows. Shadows, if used, appear only as a response to state (e.g., hover, elevation, focus) or to lift critical modals above the operational canvas.

## 5. Do's and Don'ts

### Do:
- **Do** use motion only to confirm actions and reduce uncertainty (button presses, form validation, transitions).
- **Do** reserve crimson red for actions, alerts, and identity.
- **Do** ensure text is always readable against warm neutral backgrounds.
- **Do** provide clear feedback for QR scan success/failure.

### Don't:
- **Don't** build a cluttered government health portal with dense forms, weak hierarchy, excessive text blocks, and inconsistent spacing.
- **Don't** use scroll theatrics, dramatic page entrances, animated counters, or constant pulsing alerts.
- **Don't** use decorative or display fonts for UI labels, buttons, or data.
- **Don't** rely on color alone to communicate status (e.g., inventory labels must include text like OK, Low, Critical).
- **Don't** create generic hospital websites or overly emotional donation campaign pages.
