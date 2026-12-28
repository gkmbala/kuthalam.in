# Kuthalam.in — Deploy Checklist
# வெளியிடும் சோதனைப் பட்டியல்

## Before push to GitHub / GitHub-க்கு முன்
- [ ] WSL test passed: `bash scripts/test-local.sh lint`
- [ ] Local site opens: http://localhost:8080 (Tamil default, English switch)
- [ ] `git status` — no `config.php`, no `install.lock`, no `uploads/` photos, no `.env`
- [ ] `git diff` checked — only intended files changed
- [ ] Commit message clear, e.g. `git commit -m "Update train page"`

## Before server deploy / சர்வருக்கு முன்
- [ ] Database backup taken in cPanel (phpMyAdmin Export)
- [ ] `public_html` files backup taken
- [ ] Release tag created: `git tag v1.0.1 && git push origin v1.0.1`

## Never overwrite on server / சர்வரில் மாற்றக் கூடாதவை
- `config.php` — database password lives here, server only
- `install.lock` — installer lock, server only
- `uploads/` photos — live gallery pictures, server only
- Database content — Admin edits live in MySQL, git does not change them
- `install.php` — do NOT re-upload after first install (delete it on server)

## After deploy / வெளியிட்ட பிறகு
- [ ] https://kuthalam.in opens, hero photo shows
- [ ] Tamil default; English switch works
- [ ] Train page KTM/MV/KMU + NTES link
- [ ] https://kuthalam.in/admin login works
- [ ] https://kuthalam.in/sitemap.xml and /robots.txt open
- [ ] Enquiry form test → Admin → Enquiries
- [ ] `install.php` still deleted on server
