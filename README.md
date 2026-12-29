# 4M Consultants — Website

Static website for 4M Consultants (www.4m-consultants.com).
Single page: `index.html`.

## How updates go live
This repo is connected to cPanel (Git Version Control) on the 4m-consultants.com hosting.
1. Change `index.html` (edit here on GitHub, or a new version is pushed).
2. In cPanel → Git Version Control → this repo → **Update from Remote**, then **Deploy HEAD Commit**.
3. The `.cpanel.yml` copies the files into the site's document root — the live site updates.
