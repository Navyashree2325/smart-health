# Smart Health Camp Management System (HealthCamp+)

**VTU 3rd Semester Mini Project** — 100% Static Web Edition (**HTML5 + CSS3 + JavaScript + `localStorage`**).  
Runs directly in any browser or on **GitHub Pages** with **zero server, PHP, or SQL setup**.

## Demo Login Credentials (One-Click Demo Buttons Included)
| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@healthcamp.local` | `Admin@123` |
| **Doctor** | `ananya@healthcamp.local` | `Doctor@123` |
| **Doctor** | `karthik@healthcamp.local` | `Doctor@123` |
| **Patient** | `gagan@healthcamp.local` | `Patient@123` |

## Features
- **Public Home & Camps Directory:** Live stats, searchable/filterable health camps, seat capacity progress bars.
- **Patient Portal:** Register/Login, book camp slots with capacity checks, sequential queue token + Code-39 SVG barcode pass (`Print Slip`), cancel bookings, view/print Digital Health Checkup Reports, and submit star ratings/feedback.
- **Doctor Portal:** Filter queue by camp, status, patient name/phone/token code; one-click **Check In**; vitals & prescription form with **live BMI auto-calculation**.
- **Admin Portal:** KPI cards, visual bar charts, Create/Edit/Delete/Status-update camps, assign Lead Doctors, promote/demote user roles, view feedback, and **Export CSV** (Camps, Bookings, Health Records).
- **Reset Demo Data:** Click **Reset Demo Data** in the footer anytime to restore initial sample data.

## Files
- `index.html` — Application shell and modal container
- `style.css` — Responsive healthcare UI and print stylesheet
- `app.js` — Client-side router, `localStorage` data store, Code-39 SVG barcode generator, BMI calculator, and CSV exporter
- `VTU_PROJECT_REPORT.md` — VTU 3rd Semester mini project report draft & viva Q&A
