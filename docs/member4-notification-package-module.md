# Member 4: Notification, Package, Wellness Logging and Target Setting Module

## 1. Module Overview

This Member 4 module is part of the HealthConnect healthcare web system. It manages healthcare packages, dashboard notifications, personal wellness logs, and wellness targets. Wellness information is used only for personal tracking. It does not create medical reports, diagnoses, prescriptions, clinical notes, or treatment records because those functions belong to Member 3.

The module is designed for a Laravel web application that uses a MySQL database through XAMPP. It follows the Model-View-Controller structure. Payment functions are not included. A package registration is recorded directly after the patient confirms the selection.

The package examples used in the system are:

- Basic Health Screening Package
- Diabetes Monitoring Package
- Heart Health Package
- Wellness Consultation Package

## 2. Main Users Involved

### Patient

The patient can view active healthcare packages, read package details, register for one package, view personal notifications, and mark notifications as read.

### Doctor

The doctor can view personal system notifications and mark them as read. The doctor does not edit patient wellness logs or wellness targets in this module.

### Administrator

The administrator can add, edit, activate, and deactivate healthcare packages. The administrator can also send system announcements to all users or to a selected user role. Like other users, the administrator can view and mark personal notifications as read.

## 3. Main Functions

### Package Management

1. The administrator can add a package name, description, price, duration, and status.
2. The administrator can edit package information when details change.
3. The administrator can cancel a package instead of permanently deleting it. This protects existing registration records.
4. Patients can view active and cancelled packages. Cancelled packages remain visible with an explanation and a disabled selection button.
5. Patients can open a package details page before making a selection.
6. Patients can register for an available package without making an online payment.
7. The system prevents a patient from creating two active registrations for the same package.
8. The system creates a confirmation notification after a successful registration.

### Notification Management

1. The system stores a separate notification for each receiving user.
2. Member 4 notifications support package confirmations, package updates, package expiry reminders, wellness reminders, target progress, target achievement, missed targets, and system announcements.
3. Package updates are sent automatically to patients who have an active registration for that package.
4. Administrators can send announcements to all users or to patients, doctors, or administrators only.
5. Every user can view a personal notification list.
6. A user can mark one notification or all notifications as read.
7. A user cannot read or change another user's notifications.

### Wellness Logging

1. A patient can add one personal wellness log for each date.
2. The page uses three simple cards for exercise, hydration, and sleep.
3. For hydration, the patient selects a bottle size and bottle count. The system automatically stores the calculated total in millilitres.
4. Exercise can contain steps, duration, and an optional exercise type.
5. A patient can view, edit, and delete only their own wellness logs.
6. The system displays a simple seven-day summary without providing a diagnosis.

### Target Setting

1. A patient chooses one of three predefined daily goals: **Walk More**, **Drink More Water**, or **Improve Sleep**.
2. The patient enters ordinary information such as steps, bottles, or sleeping hours instead of technical database values.
3. Saving today's wellness log automatically updates the matching goal. The patient does not enter progress twice.
4. The system calculates the completion percentage and changes the status to completed at 100%.
5. Target statuses include `unstarted`, `active`, `completed`, `failed`, and `cancelled`. Older `achieved` records remain supported for compatibility. The interface displays patient-friendly labels such as **In Progress** and **Completed**.
6. `PatientWellnessLogObserver` connects wellness data to goals, while `HealthTargetObserver` sends a completion notification.

## 4. Suggested Database Tables

### `healthcare_packages`

| Field | Purpose |
|---|---|
| `package_id` | Primary key of the package |
| `package_name` | Name shown to patients |
| `description` | Explanation of package services |
| `price` | Package reference price; no payment is processed |
| `duration` | Number of package days |
| `status` | `active` or `cancelled`; cancelled records are retained |
| `created_by` | Administrator user ID |
| `created_at` | Date and time created |
| `updated_at` | Date and time last updated |

### `user_packages`

| Field | Purpose |
|---|---|
| `user_package_id` | Primary key of the registration |
| `patient_id` | Patient user ID |
| `package_id` | Selected package ID |
| `start_date` | Registration start date |
| `end_date` | Calculated package end date |
| `status` | Registration status, such as `active`, `completed`, or `cancelled` |
| `created_at` | Date and time registered |

### `notifications`

| Field | Purpose |
|---|---|
| `notification_id` | Primary key of the notification |
| `user_id` | User who receives the notification |
| `title` | Short notification heading |
| `message` | Full notification message |
| `type` | Notification category |
| `status` | `unread` or `read` |
| `created_at` | Date and time created |

The `patient_id`, `package_id`, `created_by`, and `user_id` fields are foreign keys. They connect the module to the existing `users` table and maintain clear relationships between records.

### `patient_wellness_logs`

| Field | Purpose |
|---|---|
| `id` | Primary key of the daily log |
| `user_id` | Logged-in patient who owns the entry |
| `log_date` | Date of the personal wellness entry |
| `hydration_volume_ml` | Bottle size multiplied by bottle count, stored in millilitres |
| `step_count` | Daily step total |
| `sleep_hours` | Hours slept |
| `exercise_minutes` | Daily exercise duration |
| `exercise_type` | Optional exercise name such as walking or cycling |
| `created_at`, `updated_at` | Record timestamps |

### `health_targets`

| Field | Purpose |
|---|---|
| `id` | Primary key of the target |
| `user_id` | Patient who owns the target |
| `target_category` | `steps`, `hydration`, or `sleep` |
| `target_value` | Value the patient wants to reach |
| `current_value` | Latest recorded progress |
| `unit` | `steps/day`, `ml/day`, or `hours/day` |
| `frequency` | Daily tracking frequency |
| `start_date`, `end_date` | Target monitoring period |
| `status` | Unstarted, active, completed, failed, or cancelled |
| `created_at`, `updated_at` | Record timestamps |

## 5. Simple Workflow

### Package Workflow

1. The administrator logs in and opens **Manage Packages**.
2. The administrator adds a new package, edits an existing package, or marks it as cancelled.
3. The system validates the entered information and saves it in `healthcare_packages`.
4. A patient logs in and opens **Packages**.
5. The patient views active packages and can also see cancelled packages marked as unavailable.
6. The patient confirms the selection.
7. The system creates a record in `user_packages` and calculates the end date.
8. The system creates a package confirmation in `notifications`.
9. If the administrator later changes the package, registered patients receive a package update notification.

### Notification Workflow

1. A Member 4 event occurs, such as package registration, package update, wellness reminder, target progress change, target achievement, missed target, or announcement.
2. Laravel creates the correct notification message.
3. The custom database notification channel stores the message for the receiving user.
4. The user opens **Notifications** from the navigation menu.
5. The user reads the message and marks it as read.

### Wellness and Target Workflow

1. The patient opens **My Daily Goals** and selects walking, hydration, or sleep.
2. The system converts the friendly input into a measurable daily target. For example, five 500 ml bottles become a 2500 ml target.
3. The patient opens **Wellness Dashboard** and records today's exercise, bottle consumption, and sleep.
4. `PatientWellnessLogObserver` retrieves the patient's active daily goals and copies the matching wellness values into current progress.
5. The model calculates the completion percentage and changes the goal to achieved when progress reaches 100%.
6. `HealthTargetObserver` creates a completion notification, such as **Daily Hydration Goal Completed**.
7. The patient can review the progress bar, seven-day summary, and notification without entering the same information again.

## 6. Laravel Implementation

The module uses the following Laravel parts:

- **Controllers:** Package controllers handle package management and registration. `NotificationController` handles the title list, detail page, filtering, read status, and deletion. `PatientWellnessLogController` validates friendly daily entries. `HealthTargetController` converts selected goal choices into measurable targets.
- **Models:** `HealthcarePackage`, `UserPackage`, `SystemNotification`, `PatientWellnessLog`, and `HealthTarget` represent Member 4 data and ownership relationships.
- **Migrations:** Compatibility migrations preserve existing tables and add only missing Member 4 columns. They do not replace Member 3 medical tables.
- **Middleware:** Authentication middleware protects all module pages. Role middleware allows only an administrator to manage packages and announcements, and only a patient to register for a package.
- **Validation:** Laravel validation checks required text, price, duration, package status, notification audience, and message length before saving data.
- **Laravel Notifications:** `DashboardNotification` uses Laravel's notification system. The custom channel limits titles to 50 characters and messages to 200 characters.
- **Observer Design Pattern:** `PatientWellnessLogObserver` automatically updates matching daily targets after a wellness log is saved. `HealthTargetObserver` creates the completion notification. Package registration and update notifications use `UserPackageObserver` and `HealthcarePackageObserver`. All observers are registered in `AppServiceProvider`.
- **Blade Views:** Responsive Blade pages provide an administrator dashboard, package forms, patient package cards, package details, an announcement form, and a notification inbox.

### Observer Pattern Theory

The Observer pattern creates a one-to-many relationship between an object and the components interested in its changes. The main object is called the **subject**, while the listening components are called **observers**. When the subject changes state, its observers are notified automatically.

In this module, the Eloquent models act as subjects. `UserPackage` produces a `created` event after a patient registers, and `HealthcarePackage` produces an `updated` event after an administrator changes a package. Laravel sends these events to the registered observer classes. The observers then create the appropriate dashboard notifications. Therefore, the package controllers only validate requests and save records; they do not need to know the detailed notification process.

This pattern is suitable because package operations may affect one or many patients. It reduces repeated controller code, keeps responsibilities separate, and makes future notification types easier to add. For example, email or SMS notification behaviour could later be added without changing the package registration controller.

The Observer pattern flow is:

1. The patient registers for a package, or an administrator updates a package.
2. The related Eloquent model is created or updated.
3. Laravel automatically fires the model event.
4. The registered observer receives the event.
5. The observer creates a `DashboardNotification` for the affected patient or patients.
6. The custom notification channel saves each message in the `notifications` table as `unread`.

Member 3 can keep medical reports, prescriptions, diagnosis, and clinical records in separate controllers and tables. Member 4 does not depend on or modify those functions, which reduces merge conflicts when the modules are combined.

## 7. Short Report Description

The Member 4 module provides package management, patient-friendly wellness logging, daily goal setting, and relevant notifications. Administrators manage packages and announcements. Patients select packages and choose walking, hydration, or sleep goals. Bottle consumption and other daily activities are automatically converted into goal progress without an online payment process or medical diagnosis.

The notification list shows only the title, time, and read status. Opening a notification displays its details and marks it as read. Package and target observers create notifications automatically. Ownership checks ensure that patients access only their own wellness logs, targets, packages, and notifications. Medical reports and other clinical functions remain outside Member 4 so another member can merge them independently.
