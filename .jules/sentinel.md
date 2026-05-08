## 2025-05-15 - [ID Enumeration in RecipeBooks]
**Vulnerability:** Accessing another user's private RecipeBook ID returned a 403 Forbidden instead of a 404 Not Found, allowing attackers to probe for existing resource IDs.
**Learning:** Standard Laravel `findOrFail()` followed by `$this->authorize()` leaks existence.
**Prevention:** Use scoped queries (e.g., `RecipeBook::forUser(auth()->user())->findOrFail($id)`) to unify "not found" and "unauthorized" responses as 404.
