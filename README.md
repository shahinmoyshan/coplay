# CoPlay - Your Ultimate Entertainment Application

CoPlay is a free PHP application that brings the world of movies, TV series, anime, and drama right to your fingertips. Enjoy a seamless streaming experience without any subscriptions or hidden fees.

[CoPlay Live Demo](https://coplay.free.nf)

![home](https://github.com/user-attachments/assets/d35cd418-f638-4794-9aab-0876a57bde94)
![player](https://github.com/user-attachments/assets/74d96d0d-91a6-4212-88b1-a0e2c65782dd)
![player-playlist](https://github.com/user-attachments/assets/d213f4ec-7ed4-43a6-8a98-1c17912d4bcd)


## Features
- **Extensive Library:** Dive into a vast collection of movies, TV series, anime, and drama spanning various genres and languages.
- **Auto Video Sources:** CoPlay has a Auto Embed Feature which provides streaming links automatically.
- **Regular Updates:** CoPlay provide integrated auto update mechanism for auto embed sources/link.
- **User-Friendly Interface:** Navigate effortlessly with our super slim, intuitive and user-friendly interface.
- **Free Access:** No subscriptions, no hidden fees – CoPlay provides free and unlimited access to a treasure trove of entertainment.


## Getting Started

### Requirements
- PHP >= 8.2 (with `curl`, `pdo_sqlite`, `fileinfo` extensions)
- Composer & Node.js / npm
- A [TMDB API Read Access Token](https://www.themoviedb.org/settings/api)

### Quick Setup
1. **Clone or Download CoPlay:**
   ```bash
   git clone https://github.com/shahinmoyshan/coplay.git
   cd coplay
   ```
2. **Run One-Command Setup:**
   `composer setup` installs PHP dependencies, creates `.env`, generates `APP_KEY`, runs SQLite migrations, installs npm packages, and builds frontend assets:
   ```bash
   composer setup
   ```
   *(Or run manually: `composer install`, copy `.env.example` to `.env`, `php spark key:generate`, `php spark migrate`, `npm install`, `npm run build`)*
3. **Configure TMDB API Key:**
   Open `.env` and set your TMDB Read Access Token (`eyJhbGci...`):
   ```env
   TMDB_API_KEY=your_tmdb_bearer_token_here
   ```
   Optionally customize `TMDB_CACHE_STORE` (e.g., `file` or `redis`) and [config/cms.php](config/cms.php).
4. **Start the Application:**
   - **Development Server:**
     ```bash
     php spark serve
     ```
     For live frontend asset watching during development, run `npm run dev` in another terminal.
   - **Production Server:** Point your web server document root to the `public/` directory (Apache `.htaccess` is already included).

   [Learn more about TinyMVC / Spark](https://tinymvc.github.io)

### Running Tests
```bash
php test
```

## Report an Issue
For additional support, feel free to [open a new issue](https://github.com/shahinmoyshan/coplay/issues) with a detailed description of the problem you are facing. I will be happy to assist you.

Enjoy your entertainment journey with CoPlay!
