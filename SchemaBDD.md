erDiagram
    USERS ||--o{ GAMES : "propose"
    USERS ||--o{ USER_GAMES : "possède"
    USERS ||--o{ USER_DLCS : "active"
    USERS ||--o{ USER_ACHIEVEMENTS : "débloque"

    GAMES ||--o{ GAMES : "est le parent de (DLC)"
    GAMES ||--o{ ACHIEVEMENTS : "contient"
    GAMES ||--o{ USER_GAMES : "est suivi dans"
    GAMES ||--o{ USER_DLCS : "est activé dans"

    ACHIEVEMENTS ||--o{ USER_ACHIEVEMENTS : "est validé par"

    USERS {
        int id PK
        string username
        string email
        string password_hash
        string role "user | admin"
        string avatar_url
        datetime created_at
    }

    GAMES {
        int id PK
        int parent_game_id FK "nullable (DLC)"
        int submitted_by_user_id FK "nullable"
        string title
        text description
        string cover_url
        date release_date
        boolean is_dlc
        string submission_status "pending | approved | rejected"
        datetime created_at
    }

    ACHIEVEMENTS {
        int id PK
        int game_id FK
        string title
        text description
        string icon_url
        boolean is_secret
        datetime created_at
    }

    USER_GAMES {
        int id PK
        int user_id FK
        int game_id FK
        string status "backlog | in_progress | completed | abandoned"
        datetime added_at
        datetime updated_at
    }

    USER_DLCS {
        int user_id PK,FK
        int dlc_id PK,FK
        boolean is_owned
        datetime added_at
    }

    USER_ACHIEVEMENTS {
        int user_id PK,FK
        int achievement_id PK,FK
        datetime unlocked_at
    }