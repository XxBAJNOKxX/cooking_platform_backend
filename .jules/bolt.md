## 2026-05-08 - [Missing search indexes on text columns]
**Learning:** In this Laravel application, several text columns used for searching (like `recipes.title`) lacked database indexes, leading to potentially slow `LIKE` queries as the dataset grows.
**Action:** Identified and added a B-tree index to `recipes.title`. Future performance audits should check other searchable text columns (e.g., `ingredients.name`, `users.username`) for similar missing indexes.
