```mermaid
erDiagram
    USERS ||--o{ USER_GAMES : "possède"
    USERS ||--o{ USER_ACHIEVEMENTS : "débloque"
    USERS ||--o{ GAME_REQUESTS : "soumet"
    USERS ||--o{ GAME_REQUEST_VOTES : "vote"

    GAMES ||--o{ GAMES : "est le parent de (DLC)"
    GAMES ||--o{ ACHIEVEMENTS : "contient"
    GAMES ||--o{ USER_GAMES : "est suivi dans"

    ACHIEVEMENTS ||--o{ USER_ACHIEVEMENTS : "est validé par"
    GAME_REQUESTS ||--o{ GAME_REQUEST_VOTES : "reçoit"

    USERS {
        int id PK
        string email UK
        string username UK
        json roles
        string password
        datetime created_at
        datetime cgu_agreed_at
        datetime inactivated_at "nullable"
        datetime deleted_at "nullable"
    }

    GAMES {
        int id PK
        int parent_game_id FK "nullable (DLC)"
        string title
        text description
        string cover_url
        date released_date
        boolean is_dlc
        datetime created_at
    }

    ACHIEVEMENTS {
        int id PK
        int game_id FK
        string title
        text description
        string icon_url "nullable"
        boolean is_secret
        datetime created_at
    }

    USER_GAMES {
        int id PK
        int user_id FK
        int game_id FK
        string status "backlog | in_progress | completed | abandoned"
        datetime added_at
        datetime updated_at "nullable"
    }

    USER_ACHIEVEMENTS {
        int id PK
        int user_id FK
        int achievement_id FK
        datetime unlocked_at
    }

    GAME_REQUESTS {
        int id PK
        int requested_by_id FK
        string title
        text description "nullable"
        string external_url "nullable"
        string status "pending | approved | rejected"
        text admin_feedback "nullable"
        int upvotes_count
        datetime created_at
        datetime updated_at "nullable"
    }

    GAME_REQUEST_VOTES {
        int id PK
        int game_request_id FK
        int user_id FK
        datetime created_at
    }
```
