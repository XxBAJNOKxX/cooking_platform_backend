## 2026-05-08 - [Missing search indexes on text columns]
**Learning:** In this Laravel application, several text columns used for searching (like `recipes.title`) lacked database indexes. Additionally, some pivot tables (`ingredient_recipe`) and foreign keys were missing indexes.
**Action:** Added a B-tree index to `recipes.title` (optimized for exact matches) and added missing indexes on `ingredient_recipe.recipe_id`, `meal_plans.recipe_id`, and `meal_plans.planned_date` to speed up the shopping list generation.
