# 🖥️ LMMS-CCS — Learning and Monitoring Management System

A learning and classroom-monitoring platform built with **Laravel** for the **College of Computing Studies (CCS)**.
It brings together assessments, learning materials, verified attendance, personalized learning recommendations, and academic-risk research tools in one role-based application.

Developed for the thesis: **“A Machine Learning-Based Early Academic Risk Detection and Personalized Learning Recommendation for CCS Students.”**

---

## 🌟 Features

### 📊 Role-Based Dashboards
- Dedicated workspaces for **Administrators**, **Professors**, and **Students**
- Summaries of users, classes, learning activities, and available classroom actions

### 🏫 Classroom and Assessment Management
- Manage classes, enrollment, quizzes, tasks, submissions, and learning materials
- Monitor classroom activity and student screens where configured
- Record attendance through session rosters, check-in, and finalization

### 📚 Learning Topics and Resource Library
- Organize assessments and learning resources by topic
- Manage approved library resources and professor-provided materials
- Track recorded material access and engagement

### 🗺️ Personalized Learning Roadmap
- Identify weak topics from qualifying assessment results
- Recommend matching learning resources through **My Learning Roadmap**
- Respect experimental/control assignments and recommendation eligibility rules

### 🧪 Research and Local Simulation
- Review experimental/control assessment participation and descriptive results
- Import TXT examinations and simulate responses using roster references without changing genuine student activity
- Export separate, pseudonymous simulation statistical packages

### 🤖 Local Academic Risk Monitoring
- Evaluate learning indicators using the reviewed local Python model integration
- Display saved classifications, evaluation context, and insufficient-data states
- Present recorded ML comparisons, confusion matrices, and research limitations


### 🎨 Modern UI
- Responsive interfaces built with **Blade**, **Tailwind CSS**, and **Alpine.js**
- Dashboard charts, searchable tables, and role-specific navigation

---

## 📸 Screenshots

Click a dashboard preview to open its full-resolution image. Detailed management screens are shown at full width for readability.

### 1. Login Page

![LMMS-CCS Login Page](docs/screenshots/login.png)

### 2. Admin Dashboard

| Dashboard Preview | Highlights |
| :---: | :--- |
| <a href="docs/screenshots/admin_dashboard.png"><img src="docs/screenshots/admin_dashboard.png" alt="LMMS-CCS Admin Dashboard" width="480"></a> | User and class summaries, activity insights, and administration shortcuts. |

### 3. Learning Topic Management

![LMMS-CCS Learning Topic Management](docs/screenshots/admin_learning_topics.png)

### 4. Resource Library

![LMMS-CCS Resource Library](docs/screenshots/admin_resource_library.png)

### 5. Professor Dashboard

| Dashboard Preview | Highlights |
| :---: | :--- |
| <a href="docs/screenshots/prof_dashboard.png"><img src="docs/screenshots/prof_dashboard.png" alt="LMMS-CCS Professor Dashboard" width="480"></a> | Access assigned classes and manage teaching activities. |

### 6. Classroom Management

![LMMS-CCS Classroom Management](docs/screenshots/prof_classroom.png)

### 7. Student Dashboard

| Dashboard Preview | Highlights |
| :---: | :--- |
| <a href="docs/screenshots/student_dashboard.png"><img src="docs/screenshots/student_dashboard.png" alt="LMMS-CCS Student Dashboard" width="480"></a> | Access enrolled classes, assessments, and learning support. |

### 8. Personalized Learning Roadmap

![LMMS-CCS Personalized Learning Roadmap](docs/screenshots/student_roadmap.png)

---

## 🛠️ Tech Stack

- **Framework:** Laravel 12, PHP 8.2+
- **Frontend:** Blade, Alpine.js, Tailwind CSS, Vite
- **Database:** MySQL / MariaDB
- **Charts and Icons:** Chart.js, Remix Icon
- **Realtime Integrations:** PeerJS
- **Local ML:** Python, scikit-learn, imbalanced-learn, pandas, and NumPy; see the pinned [ML dependencies](ml/requirements-lock.txt)
- **Testing:** PHPUnit / Laravel tests, Node.js tests, and Python tests

---

## 🚀 Getting Started

### ✅ Prerequisites

- PHP **8.2 or later**, with the extensions required by Composer and the selected database driver
- Composer
- Node.js **20.19+ within the 20.x release line, or 22.12+**, and npm, compatible with Vite 7
- A local MySQL / MariaDB instance, such as XAMPP
- Git
- Optional: the reviewed Python environment and model artifact for local ML demonstrations

Private student datasets, local credentials, and trained model binaries are not supplied by a normal source checkout. Basic LMS setup and optional ML setup are separate.

---

## 📦 Installation

These steps are for a **fresh local development installation**. Keep an existing `.env`, application key, research database, and collected records intact. Use a new, empty local database for initial setup.

### 1️⃣ Clone the Repository

```bash
git clone https://github.com/jmprz/LMMS-CCS.git
cd LMMS-CCS
```

### 2️⃣ Install Dependencies

```bash
composer install
npm install
```

### 3️⃣ Environment Setup

Create `.env` only if it does not already exist:

```bash
php -r "file_exists('.env') || copy('.env.example', '.env');"
```

Create an empty local database and configure `.env` using your own local credentials:

```dotenv
APP_NAME="LMMS-CCS"
APP_ENV=local
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lmms_ccs_local
DB_USERNAME=your_local_database_user
DB_PASSWORD=your_local_database_password
```

Configure mail and realtime services separately if those workflows will be used. Never commit `.env` or local credentials.

### 4️⃣ Generate Application Key

For the newly created local environment:

```bash
php artisan key:generate
```

### 5️⃣ Run Migrations

After confirming the connection points to the new local database:

```bash
php artisan migrate
php artisan storage:link
```

The default seeders depend on private account-import files. Do not run them automatically or import genuine research data just to populate a demonstration. Obtain authorized accounts through the project's account-management workflow.

### 6️⃣ Compile Frontend Assets

```bash
npm run dev
```

Keep this terminal running during development. For a one-time asset build, use `npm run build` instead.

### 7️⃣ Start the Development Server

In a second terminal:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Open **http://127.0.0.1:8000** and sign in with an authorized account. No default passwords are published here.

### 🤖 Optional Local ML Setup

Follow [docs/local-ml-inference.md](docs/local-ml-inference.md) for the exact reviewed environment, model path, and local-only configuration. The model is provisioned separately and inference is disabled by default. Do not retrain or replace frozen artifacts as part of application installation.

---

## 📁 Project Structure

```text
LMMS-CCS/
├── app/
│   ├── Console/Commands/       # Research, export, and simulation commands
│   ├── Http/Controllers/      # Admin, professor, student, and authentication flows
│   ├── Models/                # LMS and research data models
│   └── Services/              # Recommendations, indicators, analytics, and simulation
├── config/                    # Application and research configuration
├── database/
│   ├── migrations/            # Database schema
│   └── seeders/               # Account/import seeders; private inputs are not included
├── docs/
│   ├── screenshots/           # README screenshots
│   └── simulation/            # Simulator setup and verification guides
├── ml/                        # Python implementation and selected research evidence
├── public/                    # Public assets and JavaScript
├── resources/views/           # Blade interfaces
├── routes/                    # Web, authentication, and local ML routes
├── storage/                   # Private runtime files, datasets, and simulation outputs
└── tests/                     # Laravel and JavaScript regression tests
```

---

## 📸 Usage

- **Administrator:** Manage users, classes, learning topics, approved resources, and research experiments.
- **Professor:** Open assigned classrooms, manage assessments and materials, and review attendance and classroom activity.
- **Student:** Access enrolled classes, complete assessments, submit work, and review available learning resources.
- **My Learning Roadmap:** Review authorized topic-based recommendations and access suggested materials.
- **Academic Risk Monitoring:** In the enabled local demonstration, explicitly evaluate eligible records and review saved results. Opening a monitoring page does not trigger Python inference.

---

## 📄 License

This project is open-sourced software licensed under the [MIT License](LICENSE).
