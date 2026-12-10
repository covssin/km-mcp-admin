# KM MCP Admin Panel (WordPress Plugin)

Wtyczka administracyjna instalowana **wyłącznie w `wp-admin` na `s1.kmucha.pl`** (Opcja B). Udostępnia bezpieczny interfejs w kokpicie WordPressa do zarządzania demonem **Multi-site WordPress MCP Server** (Python 3.12).

---

## Architektura i Bezpieczeństwo („Cienki Klient”)

- Wtyczka **nie przechowuje haseł ani sekretów** w bazie danych WordPressa `s1.kmucha.pl`.
- Wszystkie dane logowania (*Application Passwords*, klucze WooCommerce) wprowadzane w formularzu są natychmiast przekazywane lokalnym połączeniem cURL pod `http://127.0.0.1:8765/admin/` i szyfrowane w bazie SQLite Pythona (Fernet AES-128-CBC + HMAC-SHA256).
- Połączenie lokalne z demonem MCP zabezpieczone jest tokenem nagłówka `X-Admin-Token` i ograniczone wyłącznie do pętli zwrotnej (`127.0.0.1`).
- Serwer Nginx jest skonfigurowany tak, aby **blokować dostęp z zewnątrz** do ścieżki `/admin`.

---

## Funkcje w `wp-admin`

1. **Podsumowanie (Dashboard):**
   - Status daemona MCP (wersja, port, status połączenia).
   - Licznik stron (wszystkie, aktywne, błędy zdrowia).
   - Podgląd 10 ostatnich wywołań narzędzi MCP przez Agenta AI.

2. **Zarządzana Lista Stron:**
   - Lista skonfigurowanych witryn (alias, URL, użytkownik techniczny, maskowane hasło).
   - Status uprawnień (Tylko odczyt vs Odczyt i zapis) oraz flaga aktywności.
   - Przycisk **Testuj** (weryfikuje połączenie REST API i obecność wtyczki Bridge).
   - Edycja i usuwanie witryny z rejestru MCP.

3. **Dodaj / Edytuj Stronę:**
   - Formularz wprowadzania nowych witryn WordPress z możliwością włączenia trybu `read_only` oraz podpięcia kluczy WooCommerce.

4. **Logi Zdarzeń (Audit Log):**
   - Historia wywołań narzędzi MCP (czas trwania w ms, status, opis/podsumowanie zdarzenia).

5. **Auto-Updater z GitHuba:**
   - Wsparcie dla automatycznych aktualizacji wtyczki z prywatnego repozytorium GitHub Releases.
