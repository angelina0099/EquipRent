# EquipRent — Plateforme de gestion de location de matériel

## Stack technique

| Couche    | Technologie                           |
|-----------|---------------------------------------|
| Backend   | PHP Laravel 11 + Sanctum (API REST)   |
| Frontend  | Vue.js 3 + Vite + Pinia + Vue Router  |
| Base de données | MySQL                           |
| Auth      | Token-based via Laravel Sanctum       |

---

## Installation

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate

# Configurer .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

> Serveur disponible sur http://localhost:8000

### Frontend

```bash
cd frontend
npm install
npm run dev
```

> Application disponible sur http://localhost:5173

---

## Comptes de démonstration

| Rôle           | Email                   | Mot de passe |
|----------------|-------------------------|--------------|
| Administrateur | admin@equiprent.ma      | admin1234    |
| Client         | karim@example.com       | password     |
| Client         | sara@example.com        | password     |
| Client         | youssef@example.com     | password     |

---

## Architecture backend

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/API/
│   │   │   ├── AuthController.php        # login, register, logout, profil
│   │   │   ├── EquipmentController.php   # catalogue + CRUD admin
│   │   │   ├── CategoryController.php    # CRUD catégories
│   │   │   ├── ReservationController.php # réservations client + admin
│   │   │   └── AdminController.php       # users + statistiques
│   │   └── Middleware/
│   │       └── AdminMiddleware.php
│   └── Models/
│       ├── User.php
│       ├── Category.php
│       ├── Equipment.php
│       └── Reservation.php
├── database/
│   ├── migrations/
│   └── seeders/DatabaseSeeder.php
└── routes/api.php
```

## Architecture frontend

```
frontend/src/
├── api/
│   ├── axios.js          # Instance Axios + intercepteurs
│   ├── auth.js           # Appels auth
│   └── index.js          # equipment, category, reservation, admin APIs
├── stores/               # Pinia
│   ├── auth.js
│   ├── equipment.js
│   ├── reservation.js
│   └── admin.js
├── router/index.js       # Routes + guards auth/admin
├── composables/
│   └── useToast.js       # Notifications globales
├── components/
│   ├── shared/
│   │   ├── ClientLayout.vue
│   │   ├── AdminLayout.vue
│   │   ├── BaseModal.vue
│   │   ├── StatusBadge.vue
│   │   ├── AppButton.vue
│   │   └── ToastNotification.vue
│   └── client/
│       └── ReservationForm.vue
└── views/
    ├── auth/
    │   ├── LoginView.vue
    │   └── RegisterView.vue
    ├── client/
    │   ├── CatalogueView.vue
    │   ├── EquipmentDetail.vue
    │   ├── MyReservations.vue
    │   └── ProfileView.vue
    └── admin/
        ├── DashboardView.vue
        ├── EquipmentView.vue
        ├── CategoriesView.vue
        ├── UsersView.vue
        └── ReservationsView.vue
```

---

## Endpoints API

### Public
| Méthode | Endpoint            | Description          |
|---------|---------------------|----------------------|
| POST    | /api/login          | Connexion            |
| POST    | /api/register       | Inscription          |
| GET     | /api/equipment      | Liste équipements    |
| GET     | /api/equipment/{id} | Détail équipement    |
| GET     | /api/categories     | Liste catégories     |

### Authentifié (client)
| Méthode | Endpoint                            | Description             |
|---------|-------------------------------------|-------------------------|
| GET     | /api/me                             | Profil utilisateur      |
| PUT     | /api/me                             | Modifier profil         |
| PUT     | /api/me/password                    | Changer mot de passe    |
| GET     | /api/reservations                   | Mes réservations        |
| POST    | /api/reservations                   | Créer une réservation   |
| PUT     | /api/reservations/{id}/cancel       | Annuler                 |

### Admin uniquement
| Méthode | Endpoint                                    | Description               |
|---------|---------------------------------------------|---------------------------|
| GET     | /api/admin/stats                            | Statistiques dashboard    |
| GET/POST| /api/admin/equipment                        | CRUD équipements          |
| PUT/DEL | /api/admin/equipment/{id}                   | Modifier/supprimer        |
| GET/POST| /api/admin/categories                       | CRUD catégories           |
| GET/POST| /api/admin/users                            | CRUD utilisateurs         |
| GET     | /api/admin/reservations                     | Toutes les réservations   |
| PUT     | /api/admin/reservations/{id}/status         | Changer le statut         |
