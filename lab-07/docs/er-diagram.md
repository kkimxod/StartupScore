# ER-диаграмма (lab-02)

Диаграмма соответствует `sql/schema.sql`.

```mermaid
erDiagram
    categories ||--o{ startups : "содержит"
    startups ||--|| evaluations : "имеет оценку"
    categories {
        int id PK
        varchar name UK
    }
    startups {
        int id PK
        int category_id FK
        varchar name UK
        text description
        smallint founded_year
        varchar website
        tinyint is_demo
        datetime created_at
    }
    evaluations {
        int id PK
        int startup_id FK,UK
        decimal financial
        decimal market
        decimal team
        decimal innovation
        decimal competitiveness
        decimal scalability
        decimal risk
        decimal score
        char rating
        datetime created_at
    }
```

В lab-02 у стартапа одна оценка (`UNIQUE startup_id`). История оценок появится в следующих лабораторных.
