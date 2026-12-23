from pptx_designer import Presentation, validate_resolved_theme
from pptx_designer.renderer.theme import ThemeComposer
from pptx_designer.tools.shapes import add_slide, rect, rrect
from pptx_designer.tools.text import text, multiline
from pptx_designer.tools.images import cover_image
from pptx_designer.tools.layout import page_number
import copy, os
from pathlib import Path

DOCS = Path(__file__).resolve().parent
PREVIEW = DOCS / "preview_ppt"
OUT = str(DOCS / "PPT_KANTIN_UTY_PRESENTASI.pptx")
SCREEN = str(PREVIEW / "padded")

# --- Theme (UTY green professional) ---
base = ThemeComposer().compose(style='professional', seed=7)
theme = copy.deepcopy(base)
theme['name'] = 'uty-green-professional'
theme['colors'] = {
  "primary": "#1F5C3A",
  "on-primary": "#FFFFFF",
  "secondary": "#DCEFE4",
  "accent": "#F0B429",
  "background": "#0F2A1D",
  "foreground": "#F5FAF7",
  "muted": "#173D2C",
  "muted-foreground": "#C7D8CF",
  "border": "#2E6B4F",
  "destructive": "#E05A5A"
}
theme['semantic_roles'] = {
  "background": "#0F2A1D",
  "surface": "#173D2C",
  "ink": "#F5FAF7",
  "muted": "#C7D8CF",
  "accent": "#F0B429",
  "accent-secondary": "#7BC89A",
  "success": "#7BC89A",
  "warning": "#F0B429",
  "danger": "#E05A5A",
  "border": "#2E6B4F",
  "data-series-1": "#1F5C3A",
  "data-series-2": "#F0B429"
}
theme['typography'] = {"heading": "Calibri", "body": "Calibri"}
validate_resolved_theme(theme)

C = {
    # semantic-ish keys used by our calls
    'bg': '#0F2A1D',
    'bg2': '#173D2C',
    'surface': '#173D2C',
    'ink': '#F5FAF7',
    'muted': '#C7D8CF',
    'accent': '#F0B429',
    'green': '#1F5C3A',
    'green_soft': '#2E6B4F',
    'white': '#FFFFFF',
    'line': '#2E6B4F',
}

prs = Presentation(theme=theme, strict_theme=True)
# 16:9 default (13.333 x 7.5)
W = 13.333
H = 7.5

def add_bg(slide, color=C['bg']):
    rect(slide, 0, 0, W, H, fill=color, line=None, C=None)

def add_top_accent(slide):
    rect(slide, 0, 0, W, 0.12, fill=C['accent'], line=None, C=None)

def add_footer_brand(slide, page, total):
    text(slide, 0.7, 7.0, 4, 0.3, 'KANTIN UTY  |  Praktik Pemrograman Web', font_size=9, color=C['muted'], bold=False, align='left', font_name='Calibri')
    text(slide, 11.2, 7.0, 1.4, 0.3, f'{page}/{total}', font_size=9, color=C['muted'], bold=False, align='right', font_name='Calibri')

def slide_title_only():
    slide = add_slide(prs)
    cover_image(slide, 0, 0, W, H, str(PREVIEW / "cover_bg.jpg"))
    # strong left scrim for guaranteed title contrast
    rect(slide, 0, 0, 6.6, H, fill='#0F2A1D', line=None, C=None)
    rect(slide, 6.6, 0, 0.07, H, fill=C['accent'], line=None, C=None)
    rect(slide, 0.85, 5.35, 1.7, 0.08, fill=C['accent'], line=None, C=None)
    # ONLY the presentation title (per requirement)
    text(slide, 0.85, 2.6, 5.6, 1.6, 'KANTIN UTY', font_size=60, color=C['white'], bold=True, align='left', font_name='Calibri')
    return slide

def slide_team():
    slide = add_slide(prs)
    add_bg(slide, C['bg'])
    rect(slide, 0, 0, W, 0.12, fill=C['accent'], line=None, C=None)
    # Only names and NPM (4 people) - no extra headings per brief
    rrect(slide, 1.0, 0.9, 11.3, 5.7, fill='#173D2C', line=C['line'], C=None)
    rect(slide, 1.0, 0.9, 0.10, 5.7, fill=C['accent'], line=None, C=None)
    members = [
        ('Nama Anggota 1', 'NPM'),
        ('Nama Anggota 2', 'NPM'),
        ('Nama Anggota 3', 'NPM'),
        ('Nama Anggota 4', 'NPM'),
    ]
    y = 1.45
    for i, (nama, npm) in enumerate(members):
        text(slide, 1.6, y, 5.4, 0.55, nama, font_size=25, color=C['white'], bold=True, align='left', font_name='Calibri')
        text(slide, 7.6, y, 4.0, 0.55, npm, font_size=23, color=C['muted'], bold=False, align='right', font_name='Calibri')
        if i < 3:
            rect(slide, 1.6, y+0.82, 10.0, 0.015, fill='#2E6B4F', line=None, C=None)
        y += 1.22
    return slide

def slide_problem():
    slide = add_slide(prs)
    add_bg(slide, C['bg'])
    rect(slide, 0, 0, W, 0.12, fill=C['accent'], line=None, C=None)
    # One single core problem (per brief: "cukup sebuah permasalahan")
    rrect(slide, 0.9, 1.0, 11.5, 5.4, fill='#173D2C', line=C['line'], C=None)
    rect(slide, 0.9, 1.0, 0.12, 5.4, fill=C['accent'], line=None, C=None)
    text(slide, 1.5, 1.5, 10.2, 0.45, 'PERMASALAHAN', font_size=14, color=C['accent'], bold=True, align='left', font_name='Calibri')
    text(slide, 1.5, 2.15, 10.2, 1.6, 'Informasi menu dan pemesanan kantin belum terpusat serta masih dicatat secara manual.', font_size=32, color=C['white'], bold=True, align='left', font_name='Calibri')
    rect(slide, 1.5, 4.15, 1.4, 0.06, fill=C['accent'], line=None, C=None)
    text(slide, 1.5, 4.55, 10.2, 1.2, 'Karena itu kami membuat web KANTIN UTY agar mahasiswa bisa melihat menu dan memesan dengan mudah, sementara admin dapat mengelola data menu secara rapi.', font_size=17, color=C['muted'], bold=False, align='left', font_name='Calibri')
    return slide

def slide_screenshot(page_no, total, label, title_s, bullets, img_name):
    slide = add_slide(prs)
    add_bg(slide, C['bg'])
    add_top_accent(slide)
    text(slide, 0.8, 0.55, 5.5, 0.35, label, font_size=13, color=C['accent'], bold=True, align='left', font_name='Calibri')
    text(slide, 0.8, 0.9, 5.8, 0.8, title_s, font_size=30, color=C['white'], bold=True, align='left', font_name='Calibri')

    # bullets panel
    rrect(slide, 0.8, 1.9, 4.5, 4.6, fill='#173D2C', line=C['line'], C=None)
    text(slide, 1.05, 2.15, 4.0, 0.35, 'Poin inti:', font_size=13, color=C['accent'], bold=True, align='left', font_name='Calibri')
    by = 2.65
    for b in bullets:
        text(slide, 1.05, by, 0.2, 0.3, '•', font_size=16, color=C['accent'], bold=True, align='left', font_name='Calibri')
        text(slide, 1.3, by, 3.75, 0.8, b, font_size=14, color=C['ink'], bold=False, align='left', font_name='Calibri')
        by += 0.95

    # screenshot frame
    rrect(slide, 5.65, 1.25, 6.9, 5.25, fill='#102E20', line=C['line'], C=None)
    img_path = os.path.join(SCREEN, img_name)
    if os.path.exists(img_path):
        # place image with small inset for frame
        cover_image(slide, 5.8, 1.4, 6.6, 4.95, img_path)
    else:
        text(slide, 6.0, 3.7, 6.0, 0.5, f'[Screenshot tidak ditemukan: {img_name}]', font_size=14, color=C['muted'], bold=False, align='center', font_name='Calibri')

    add_footer_brand(slide, page_no, total)
    return slide

def slide_closing(page_no, total):
    slide = add_slide(prs)
    add_bg(slide, C['bg'])
    rect(slide, 0, 0, W, H*0.45, fill='#143726', line=None, C=None)
    rect(slide, 0, H*0.45, W, 0.06, fill=C['accent'], line=None, C=None)
    text(slide, 0.8, 2.5, 11.7, 1.2, 'Terima Kasih', font_size=56, color=C['white'], bold=True, align='center', font_name='Calibri')
    text(slide, 0.8, 3.8, 11.7, 0.5, 'KANTIN UTY — Praktik Pemrograman Web', font_size=16, color=C['muted'], bold=False, align='center', font_name='Calibri')
    add_footer_brand(slide, page_no, total)
    return slide

# Build slides
slides = []
slides.append(slide_title_only())
slides.append(slide_team())
slides.append(slide_problem())

screenshot_pages = [
    ('TAMPILAN WEB', 'Beranda (Landing Page)', [
        'Halaman utama KANTIN UTY sebagai pintu masuk web.',
        'Menyediakan navigasi ke Menu, Pesanan, dan Admin.',
        'Menampilkan informasi singkat sistem secara jelas.'
    ], 'home.png'),
    ('TAMPILAN WEB', 'Daftar Menu Kantin', [
        'Menu ditampilkan per kantin dengan nama, harga, dan deskripsi.',
        'Pengguna bisa memilih menu yang ingin dipesan.',
        'Tampilan dibuat sederhana agar mudah dipahami.'
    ], 'menu.png'),
    ('TAMPILAN WEB', 'Popup Jumlah Pesanan', [
        'Saat klik "Pesan", muncul popup untuk isi jumlah item.',
        'Pengguna bisa menambah/kurangi jumlah sebelum konfirmasi.',
        'Item yang dipilih masuk ke keranjang/panel pesanan.'
    ], 'menu_popup.png'),
    ('TAMPILAN WEB', 'Daftar Pesanan', [
        'Menampilkan pesanan yang sudah tersimpan di database.',
        'Informasi utama: nama pemesan, item, dan total harga.',
        'Data dimuat dari API sehingga riwayat pesanan tampil rapi.'
    ], 'pesanan.png'),
    ('TAMPILAN WEB', 'Dashboard Admin', [
        'Admin login untuk mengakses halaman pengelolaan.',
        'Mendukung CRUD menu (tambah, edit, hapus).',
        'Perubahan menu langsung berdampak ke tampilan user.'
    ], 'admin_dashboard.png'),
]

# We'll insert screenshot slides; page numbers will be added where appropriate
# But easier to compute total now (3 + len(screenshot_pages) + 1)
total = 3 + len(screenshot_pages) + 1
# add footer to slide 2-3 manually (slide 1 must only show title)
# slide 1: NO footer (per user request: only title)
# slide 2 & 3 kept strictly to the brief (no extra footer text)

page_no = 4
for label, title_s, bullets, img_name in screenshot_pages:
    slides.append(slide_screenshot(page_no, total, label, title_s, bullets, img_name))
    page_no += 1

slides.append(slide_closing(page_no, total))

prs.save(OUT)
print('saved:', OUT)
print('slides:', len(prs.slides))
