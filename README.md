# 🎓 Vocational Training Management Portal — SECL Bilaspur

## 📌 Project Overview
The **Vocational Training Management Portal** is a full-stack, role-based web application developed during my internship in the **Systems Department at South Eastern Coalfields Limited (SECL), Bilaspur**. 

The primary objective of this project is to digitize and streamline the administration of vocational training programs. It replaces manual record-keeping with a centralized database system to track student onboarding, personal details, daily activity logs, and training timelines[cite: 1, 3, 8].

---

## 🔄 End-to-End System Workflow

```text
┌─────────────────────────────────────────────────────────────────────────────┐
│                             SYSTEM WORKFLOW                                 │
└─────────────────────────────────────────────────────────────────────────────┘

  ┌──────────────────┐
  │   Admin Portal   │
  └────────┬─────────┘
           │
           ├─► 1. Registers Trainee (Name, Mobile, College, Timeline, Instructor)
           │
           ├─► 2. Auto-Generates Credentials (User ID & Default Password)
           │
           └─► 3. Monitors Reports & Searches Trainee Records

  ┌──────────────────┐
  │  Student Portal  │
  └────────┬─────────┘
           │
           ├─► 1. Log in via index.html using generated User ID & Default Password
           │
           ├─► 2. System forces Password Change on first login (Security Protocol)
           │
           ├─► 3. Student views profile, timeline, and assigned instructor details
           │
           └─► 4. Submits Daily Activity Reports & Views History
