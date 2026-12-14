# Linda Paints coastal gallery

Open [index.html](index.html) in a browser to preview all 15 original homepage paintings. The preview works offline. It shows prices when a visitor opens a painting. The order and initial prices come from [Linda’s original gallery](https://sites.google.com/view/lindapaints/home).

## Editing the design

Edit the page in `src/gallery.html`, the logo in `logo.svg`, and the browser behavior in `src/app.js`. The iPhone management form lives in `src/studio.html`. Run `node build.cjs` from this directory with Node.js 22 or later to regenerate the read-only preview. No packages are required.

## Hosted gallery

The hosted version uses a Sites Worker, trusted Sites sign-in headers and an R2 bucket named `BUCKET`. The hosting platform must provide and protect those headers. Use the existing Sites project to retain its saved paintings.

Set `GALLERY_OWNER_EMAIL` to the owner's Sites sign-in email and `SITES_PROJECT_ID` to the intended project ID in the build environment. Run `node build.cjs --sites` from this directory. The build produces the hosting manifest and Worker bundle for the Sites deployment workflow. Keep generated deployment files private. A GitHub push does not deploy this folder.

The owner can visit `/studio` to upload photos, edit prices and framing, and remove or restore paintings. The first save creates the catalog in R2. Later changes are stored there, independently of the seed files and this preview. Removing a painting hides it from the gallery and preserves it for restoration.

The PHP storefront and cPanel configuration at the repository root remain independent.
