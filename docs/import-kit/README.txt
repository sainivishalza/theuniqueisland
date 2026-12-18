ISLAND IMPORT KIT (The Unique Island)

Use this only for islands you hold the rights to: you are the listing broker, or the owner gave you the photos and videos.
Do not copy photos, videos or text from other websites.

1. Fill islands.csv: one row per island. See islands.example.csv. Columns:
   title, country_code (2 letters, PH, FJ ...), listing_type (sale/rent/both), region, lat, lng, area_ha,
   island_type (ocean, lake, river, atoll, coral, volcanic, mangrove), ownership_type (freehold, torrens_title,
   tax_declaration, leasehold, corporation, other), sale_price + sale_currency, rent_price_night + rent_currency,
   description (your own words), source_url (optional), video_url (https link to YouTube/Vimeo/.mp4),
   asset_source (REQUIRED: owner, broker_feed, own_listing or licensed_stock), permission_date (REQUIRED: YYYY-MM-DD,
   the day you were given permission). Rows without them are refused. Keep the written permission on file.
2. Photos: put the owner's pictures in photos/<island-name-as-web-address>/ (Coral Key -> coral-key).
   JPG, PNG or WebP, at most 10 MB each, up to 30 per island.
3. 360 photos (optional): panoramas/<island>/ . Each must be twice as wide as tall, at least 2000 px wide (up to 8 per island).
   The file name becomes the scene name (the-dock.jpg -> The Dock).
4. 3D model (optional): model/<island>.glb , at most 25 MB.
5. Send the folder (zipped) to the site admin, who runs:
     php artisan islands:import-pack "path/to/folder"            (check only, creates nothing)
     php artisan islands:import-pack "path/to/folder" --commit    (imports as DRAFTS)
6. Review each draft in the admin, add details, then approve. Contact details on every listing are always the site's own.
