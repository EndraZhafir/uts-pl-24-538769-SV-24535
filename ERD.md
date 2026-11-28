# ERD & Desain Data: Catatan Progres Baca (`reading_notes`)

## Diagram Relasi Entitas

```mermaid
erDiagram
    users ||--o{ reading_notes : "menulis"
    books ||--o{ reading_notes : "memiliki"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        string remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    books {
        bigint id PK
        string title
        string author
        enum type "novel, comic, anthology"
        integer published_year
        enum status "unread, reading, completed"
        timestamp created_at
        timestamp updated_at
    }

    reading_notes {
        bigint id PK
        bigint book_id FK "NOT NULL, ON DELETE CASCADE"
        bigint user_id FK "NOT NULL, ON DELETE CASCADE"
        varchar chapter_label "50, NOT NULL"
        int_unsigned page_number "NOT NULL"
        text note "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
