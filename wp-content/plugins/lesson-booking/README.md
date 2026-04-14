# Lesson Booking Plugin

Sistema completo di gestione prenotazioni lezioni con calendario interattivo, API REST e pannello amministrativo per WordPress.

## Caratteristiche

- **Custom Post Types**: Gestione lezioni e prenotazioni
- **Calendario Interattivo**: FullCalendar integrato con filtri e viste multiple
- **REST API**: Endpoints completi per gestione lezioni e prenotazioni
- **Pannello Amministrativo**: Gestione avanzata con filtri ed export CSV
- **Sistema Email**: Notifiche automatiche con template HTML personalizzabili
- **Responsive**: Design ottimizzato per tutti i dispositivi
- **Sicurezza**: Validazione, sanitizzazione e protezione CSRF/XSS

## Installazione

1. Carica la cartella `lesson-booking` in `/wp-content/plugins/`
2. Attiva il plugin dal menu "Plugin" in WordPress
3. Vai su "Lezioni" nel menu admin per iniziare

## Shortcodes

### [lesson_calendar]

Mostra un calendario interattivo delle lezioni con possibilità di prenotazione.

**Utilizzo base:**
```
[lesson_calendar]
```

**Con filtro categoria:**
```
[lesson_calendar category="surf"]
```

**Parametri:**
- `category` (opzionale): Filtra per categoria (es. surf, sup, windsurf, kitesurf)

**Funzionalità:**
- Vista mensile, settimanale e lista
- Click su evento per aprire modal con dettagli
- Form di prenotazione integrato
- Aggiornamento in tempo reale dei posti disponibili
- Validazione client-side e server-side

### [lesson_list]

Mostra una lista semplice delle prossime lezioni.

**Utilizzo base:**
```
[lesson_list]
```

**Con parametri:**
```
[lesson_list count="10" category="surf"]
```

**Parametri:**
- `count` (default: 5): Numero di lezioni da mostrare
- `category` (opzionale): Filtra per categoria

## REST API Endpoints

### Base URL
```
/wp-json/lesson-booking/v1
```

### GET /lessons

Recupera lista delle lezioni future pubblicate.

**Parametri query:**
- `from` (YYYY-MM-DD): Data inizio
- `to` (YYYY-MM-DD): Data fine
- `category` (string): Filtra per categoria

**Esempio:**
```
GET /wp-json/lesson-booking/v1/lessons?from=2024-01-01&category=surf
```

**Risposta:**
```json
[
  {
    "id": 123,
    "title": "Lezione Surf Base",
    "content": "Descrizione...",
    "date": "2024-06-15",
    "time": "10:00",
    "duration": 60,
    "instructor": "Marco Rossi",
    "category": "surf",
    "spots_total": 10,
    "spots_remaining": 5,
    "permalink": "https://example.com/lezione/surf-base"
  }
]
```

### GET /lessons/{id}

Recupera dettaglio singola lezione.

**Esempio:**
```
GET /wp-json/lesson-booking/v1/lessons/123
```

**Risposta:**
```json
{
  "id": 123,
  "title": "Lezione Surf Base",
  "content": "Descrizione completa...",
  "date": "2024-06-15",
  "time": "10:00",
  "duration": 60,
  "instructor": "Marco Rossi",
  "category": "surf",
  "spots_total": 10,
  "spots_remaining": 5,
  "permalink": "https://example.com/lezione/surf-base"
}
```

### POST /bookings

Crea una nuova prenotazione.

**Headers richiesti:**
```
Content-Type: application/json
X-WP-Nonce: {nonce}
```

**Body (JSON):**
```json
{
  "lesson_id": 123,
  "name": "Mario Bianchi",
  "email": "mario@example.com"
}
```

**Risposta successo (201):**
```json
{
  "success": true,
  "booking_id": 456,
  "message": "Prenotazione creata con successo!",
  "booking": {
    "id": 456,
    "lesson_id": 123,
    "name": "Mario Bianchi",
    "email": "mario@example.com",
    "status": "pending"
  }
}
```

**Risposta errore (400/404/500):**
```json
{
  "error": "Nessun posto disponibile"
}
```

**Validazioni:**
- Lezione deve esistere ed essere pubblicata
- Lezione deve essere futura
- Devono esserci posti disponibili
- Email deve essere valida
- Tutti i campi sono obbligatori

### GET /bookings/mine

Recupera le prenotazioni dell'utente loggato (richiede autenticazione).

**Risposta:**
```json
[
  {
    "id": 456,
    "lesson": {
      "id": 123,
      "title": "Lezione Surf Base",
      ...
    },
    "status": "confirmed",
    "created": "2024-06-01 10:30:00"
  }
]
```

## Pannello Amministrativo

### Menu "Lezioni"

Accesso rapido a tutte le funzionalità di gestione.

#### Tutte le Lezioni

**Funzionalità:**
- Lista completa con ordinamento per data
- Filtri per stato (pubblicato/bozza) e data
- Contatore prenotazioni per lezione
- Link rapidi a modifica e visualizzazione
- Visualizzazione posti rimanenti

**Campi lezione:**
- **Titolo**: Nome della lezione
- **Contenuto**: Descrizione dettagliata
- **Data**: Data della lezione (YYYY-MM-DD)
- **Ora Inizio**: Orario (HH:MM)
- **Durata**: Minuti (multipli di 15)
- **Posti Massimi**: Capacità totale
- **Posti Rimanenti**: Auto-calcolato con le prenotazioni
- **Nome Docente**: Istruttore assegnato
- **Categoria**: surf, sup, windsurf, kitesurf

#### Prenotazioni

**Funzionalità:**
- Lista tutte le prenotazioni
- Filtri per lezione e stato
- Cambio stato (pending → confirmed/cancelled)
- Export CSV con filtri applicati
- Visualizzazione dati utente e lezione

**Stati prenotazione:**
- `pending`: In attesa di conferma
- `confirmed`: Confermata
- `cancelled`: Annullata

**Azioni:**
- Conferma prenotazione: Invia email di conferma
- Annulla prenotazione: Ripristina posto disponibile e invia email
- Export CSV: Scarica elenco filtrato

### Export CSV

Il file CSV include:
- ID prenotazione
- Nome utente
- Email utente
- Titolo lezione
- Data lezione
- Stato prenotazione
- Data creazione

## Sistema Email

### Email Automatiche

Le email vengono inviate automaticamente in questi casi:

1. **Creazione prenotazione**: Email di conferma ricezione
2. **Cambio stato**: Email di notifica aggiornamento
3. **Annullamento**: Email di notifica cancellazione

### Personalizzazione Template

Il template email si trova in:
```
/wp-content/plugins/lesson-booking/templates/email-confirmation.php
```

**Variabili disponibili** (`$email_data`):
- `user_name`: Nome utente
- `lesson_title`: Titolo lezione
- `lesson_date`: Data formattata
- `lesson_time`: Orario
- `lesson_duration`: Durata in minuti
- `instructor`: Nome istruttore
- `status`: Stato prenotazione
- `booking_id`: ID prenotazione

**Colori tema integrati:**
- Primary: `#CC3366`
- Text: `#333333`
- Border: `#cccccc`
- Background Light: `#f9f9f9`

## Integrazione Tema

Il plugin è stato sviluppato per integrarsi perfettamente con **Hello Elementor**:

- Colori consistenti con il tema
- Font stack identico
- Border radius e spacing uniformi
- Form styling compatibile
- Responsive breakpoint allineati

**CSS Variables utilizzate:**
```css
--primary-color: #CC3366;
--text-color: #333333;
--border-color: #cccccc;
--border-radius: 3px;
```

## Sicurezza

### Protezioni Implementate

1. **Input Sanitization**:
   - `sanitize_text_field()` per testo
   - `sanitize_email()` per email
   - `absint()` per numeri
   - Escape output con `esc_html()`, `esc_attr()`, `esc_url()`

2. **Validazione**:
   - Controllo email valida
   - Verifica esistenza lezione
   - Check posti disponibili
   - Validazione date future

3. **Nonce Protection**:
   - Admin actions con `wp_nonce_field()`
   - REST API con `X-WP-Nonce` header
   - Form submission verificati

4. **Capability Checks**:
   - Admin pages: `manage_options`
   - Post editing: `edit_post`

5. **Atomic Operations**:
   - Transazioni database per decremento posti
   - Rollback automatico su errori

## Sviluppo

### Struttura File

```
lesson-booking/
├── lesson-booking.php          # Bootstrap plugin
├── includes/
│   ├── class-post-types.php    # CPT e metabox
│   ├── class-rest-api.php      # Endpoints REST
│   ├── class-booking.php       # Logica prenotazioni
│   ├── class-admin.php         # Pagine admin
│   └── class-shortcodes.php    # Shortcodes
├── assets/
│   ├── js/
│   │   └── lesson-calendar.js  # FullCalendar logic
│   └── css/
│       └── lesson-calendar.css # Styling calendario
├── templates/
│   ├── admin-lessons.php       # Template admin lezioni
│   ├── admin-bookings.php      # Template admin prenotazioni
│   ├── email-confirmation.php  # Template email
│   └── shortcode-calendar.php  # Template calendario
└── README.md
```

### Namespace

Tutto il codice PHP usa il namespace `LessonBooking\`:
```php
namespace LessonBooking;

class MyClass {
  // ...
}
```

### Hooks Disponibili

**Actions:**
- `lesson_booking_after_create`: Dopo creazione prenotazione
- `lesson_booking_status_changed`: Cambio stato prenotazione

**Filters:**
- `lesson_booking_email_subject`: Modifica subject email
- `lesson_booking_email_headers`: Modifica headers email

## Debug

Attiva WP_DEBUG per logging errori:

```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Log disponibili in:
- `/wp-content/debug.log`
- Browser Console (JavaScript)

## Requisiti

- WordPress 6.0+
- PHP 7.4+
- MySQL 5.7+ o MariaDB 10.2+
- Browser moderni (Chrome, Firefox, Safari, Edge)

## Browser Support

- Chrome/Edge (ultimi 2 versioni)
- Firefox (ultimi 2 versioni)
- Safari (ultimi 2 versioni)
- Mobile Safari iOS 12+
- Chrome Mobile Android 8+

## Changelog

### 1.0.0 - 2024
- Rilascio iniziale
- Custom Post Types (Lesson e Booking)
- REST API completa
- Calendario FullCalendar
- Pannello amministrativo
- Sistema email automatico
- Export CSV
- Shortcodes [lesson_calendar] e [lesson_list]

## Licenza

GPL v3 or later

## Supporto

Per problemi o richieste di funzionalità, apri una issue nel repository del progetto.

## Credits

- Sviluppato per Breakpoint Surf School
- FullCalendar: https://fullcalendar.io/
- WordPress REST API: https://developer.wordpress.org/rest-api/