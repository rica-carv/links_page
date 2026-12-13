# Links page plugin for e107 V2

13.12.2026 Version 3.1.0
- Updated database routines to e107 v2.3+ standards (`e107::getDb()` and strict `QueryBuilder`)
- Removed `global` variables from frontend and menu shortcodes in favor of `$this->var` / `$sc->setVars()`
- Removed obsolete legacy files (`frmediaman/`, `languages/eversion/`, `admin_vupdate.php`, `e_update.php`)
- Fixed category SEF validation table name (`links_page_cat`) and active link counting
- PHP 8.2+ compatibility updates

17.3.2025 Version 3.0.0b (reborn)
- Changed to some E107 V2.3 plugins standards...

25.5.2017 Version 2.2.1 changes
- Minor LAN cleanup
- Start of templates code updated to V2.x standards
- Minor PHP code changes
- Captions are now fully customized via templates

28.6.2016 changed version to 2.2 for the sake versioning system on e107.org

16.5.2016 Version 2.1.3 mirror changes
- #17 not correct titles in admin option

21.3.2016 Version 2.1.2 Mirror changes
- #16 navigation on comment page
- #15 replace old comment handler
- #14 missing key in e_url.php   
- #13 e_rss - mistypo

23.2.2016 Version 2.1.1 Stable version
  # correct bug with ordering
  
22.2.2016 Version 2.1.0 Stable version

Thanks Norwayman for help with testing 