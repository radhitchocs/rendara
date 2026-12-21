"""Pembuat .docx minimal tanpa dependensi (WordprocessingML ditulis langsung)."""
import re
import struct
import zipfile
from xml.sax.saxutils import escape

EMU_PER_CM = 360000
TEXT_WIDTH_CM = 14.0  # A4 21 cm - kiri 4 cm - kanan 3 cm


def png_size(path):
    with open(path, 'rb') as f:
        head = f.read(24)
    return struct.unpack('>II', head[16:24])


def run(text, bold=False, italic=False, mono=False, size=None):
    props = ''
    if bold:
        props += '<w:b/>'
    if italic:
        props += '<w:i/>'
    if mono:
        props += '<w:rFonts w:ascii="Courier New" w:hAnsi="Courier New" w:cs="Courier New"/>'
    if size:
        props += f'<w:sz w:val="{size}"/><w:szCs w:val="{size}"/>'
    rpr = f'<w:rPr>{props}</w:rPr>' if props else ''
    return f'<w:r>{rpr}<w:t xml:space="preserve">{escape(text)}</w:t></w:r>'


def inline(text):
    """**tebal**, *miring*, `kode` → run."""
    out = []
    for part in re.split(r'(\*\*[^*]+\*\*|`[^`]+`|\*[^*]+\*)', text):
        if not part:
            continue
        if part.startswith('**'):
            out.append(run(part[2:-2], bold=True))
        elif part.startswith('`'):
            out.append(run(part[1:-1], mono=True, size=22))
        elif part.startswith('*'):
            out.append(run(part[1:-1], italic=True))
        else:
            out.append(run(part))
    return ''.join(out)


class Doc:
    def __init__(self):
        self.body = []
        self.media = []  # (name, path)
        self.rels = []
        self.lists = 0
        self.num_instances = []  # (numId, abstractId)
        self.headings = []  # (level, text)
        self.anchors = []  # judul dan keterangan gambar/tabel sesuai urutan, dicari halamannya di PDF
        self.captions = {'Gambar': [], 'Tabel': []}
        self.toc_pages = {}  # text -> page number

    def _anchor_caption(self, caption):
        kind = caption.split(' ', 1)[0]
        if kind in self.captions:
            self.captions[kind].append(caption)
            self.anchors.append(caption)

    # ---- blok -----------------------------------------------------------
    def p(self, text, style=None, align=None, indent=True, keep=False):
        ppr = ''
        if style:
            ppr += f'<w:pStyle w:val="{style}"/>'
        if keep:
            ppr += '<w:keepNext/>'
        if not indent:
            ppr += '<w:ind w:firstLine="0"/>'
        if align:
            ppr += f'<w:jc w:val="{align}"/>'
        self.body.append(f'<w:p><w:pPr>{ppr}</w:pPr>{inline(text)}</w:p>')

    def h1(self, text):
        self.headings.append((1, text))
        self.anchors.append(text)
        self.body.append(f'<w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr>{run(text)}</w:p>')

    def h2(self, text):
        self.headings.append((2, text))
        self.anchors.append(text)
        self.body.append(f'<w:p><w:pPr><w:pStyle w:val="Heading2"/></w:pPr>{run(text)}</w:p>')

    def h3(self, text):
        self.body.append(f'<w:p><w:pPr><w:pStyle w:val="Heading3"/></w:pPr>{run(text)}</w:p>')

    def page_break(self):
        self.body.append('<w:p><w:r><w:br w:type="page"/></w:r></w:p>')

    def blank(self, n=1):
        for _ in range(n):
            self.body.append('<w:p><w:pPr><w:pStyle w:val="NoIndent"/></w:pPr></w:p>')

    def _new_list(self, ordered):
        self.lists += 1
        num_id = self.lists
        self.num_instances.append((num_id, 1 if ordered else 0))
        return num_id

    def bullets(self, items, ordered=False, align=None):
        num_id = self._new_list(ordered)
        jc = f'<w:jc w:val="{align}"/>' if align else ''
        for item in items:
            self.body.append(
                f'<w:p><w:pPr><w:pStyle w:val="ListParagraph"/><w:numPr><w:ilvl w:val="0"/><w:numId w:val="{num_id}"/></w:numPr>{jc}</w:pPr>{inline(item)}</w:p>'
            )

    def code(self, text, caption=None):
        if caption:
            self.p(caption, style='Caption', keep=True)
        lines = text.strip('\n').split('\n')
        for i, line in enumerate(lines):
            keep = '<w:keepNext/>' if i < len(lines) - 1 else ''
            self.body.append(
                f'<w:p><w:pPr><w:pStyle w:val="Code"/>{keep}</w:pPr>{run(line if line else " ")}</w:p>'
            )
        self.body.append('<w:p><w:pPr><w:pStyle w:val="NoIndent"/><w:spacing w:after="0" w:line="240" w:lineRule="auto"/></w:pPr></w:p>')

    def table(self, header, rows, widths_cm, caption=None, font_half_points=None):
        if caption:
            self._anchor_caption(caption)
            self.p(caption, style='Caption', keep=True)
        total = sum(widths_cm)
        grid = ''.join(f'<w:gridCol w:w="{int(w / total * TEXT_WIDTH_CM * 567)}"/>' for w in widths_cm)
        size = f'<w:sz w:val="{font_half_points}"/><w:szCs w:val="{font_half_points}"/>' if font_half_points else ''

        def cell(text, w, head=False):
            shade = '<w:shd w:val="clear" w:color="auto" w:fill="D9D9D9"/>' if head else ''
            rpr_b = '<w:b/>' if head else ''
            runs = ''.join(
                f'<w:r><w:rPr>{rpr_b}{size}</w:rPr><w:t xml:space="preserve">{escape(t)}</w:t></w:r>' if not t.startswith('`') else run(t.strip('`'), mono=True, size=(font_half_points or 24) - 2)
                for t in [text]
            )
            return (f'<w:tc><w:tcPr><w:tcW w:w="{int(w / total * TEXT_WIDTH_CM * 567)}" w:type="dxa"/>{shade}</w:tcPr>'
                    f'<w:p><w:pPr><w:pStyle w:val="TableText"/></w:pPr>{runs}</w:p></w:tc>')

        xml = ['<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/><w:tblW w:w="0" w:type="auto"/>'
               '<w:tblBorders><w:top w:val="single" w:sz="4" w:color="000000"/><w:left w:val="single" w:sz="4" w:color="000000"/>'
               '<w:bottom w:val="single" w:sz="4" w:color="000000"/><w:right w:val="single" w:sz="4" w:color="000000"/>'
               '<w:insideH w:val="single" w:sz="4" w:color="000000"/><w:insideV w:val="single" w:sz="4" w:color="000000"/></w:tblBorders>'
               f'<w:tblCellMar><w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>{grid}</w:tblGrid>']
        xml.append('<w:tr><w:trPr><w:tblHeader/></w:trPr>' + ''.join(cell(h, w, True) for h, w in zip(header, widths_cm)) + '</w:tr>')
        for row in rows:
            xml.append('<w:tr><w:trPr><w:cantSplit/></w:trPr>' + ''.join(cell(str(c), w) for c, w in zip(row, widths_cm)) + '</w:tr>')
        xml.append('</w:tbl>')
        self.body.append(''.join(xml))
        self.body.append('<w:p><w:pPr><w:pStyle w:val="NoIndent"/><w:spacing w:after="0" w:line="240" w:lineRule="auto"/></w:pPr></w:p>')

    def _media(self, path):
        idx = len(self.media) + 1
        name = f'image{idx}.png'
        rid = f'rIdImg{idx}'
        self.media.append((name, path))
        self.rels.append(f'<Relationship Id="{rid}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/{name}"/>')
        return idx, name, rid

    @staticmethod
    def _pic(idx, name, rid, cx, cy, border=True):
        line = '<a:ln w="6350"><a:solidFill><a:srgbClr val="808080"/></a:solidFill></a:ln>' if border else ''
        return ('<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                f'<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:nvPicPr><pic:cNvPr id="{idx}" name="{name}"/><pic:cNvPicPr/></pic:nvPicPr>'
                f'<pic:blipFill><a:blip r:embed="{rid}"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
                f'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="{cx}" cy="{cy}"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
                f'{line}</pic:spPr></pic:pic></a:graphicData></a:graphic>')

    def image(self, path, width_cm, caption=None, alt='', border=True):
        idx, name, rid = self._media(path)
        w, h = png_size(path)
        cx = int(width_cm * EMU_PER_CM)
        cy = int(cx * h / w)
        keep = '<w:keepNext/>' if caption else ''
        self.body.append(
            f'<w:p><w:pPr><w:pStyle w:val="Figure"/>{keep}</w:pPr><w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            f'<wp:extent cx="{cx}" cy="{cy}"/><wp:docPr id="{idx}" name="Gambar {idx}" descr="{escape(alt, {chr(34): "&quot;"})}"/>'
            '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
            f'{self._pic(idx, name, rid, cx, cy, border)}</wp:inline></w:drawing></w:r></w:p>'
        )
        if caption:
            self._anchor_caption(caption)
            self.p(caption, style='Caption')

    def cover(self, path, alt):
        """Gambar selebar halaman A4 di belakang teks pada halaman pertama, lalu pindah halaman."""
        idx, name, rid = self._media(path)
        cx, cy = int(21.0 * EMU_PER_CM), int(29.7 * EMU_PER_CM)
        self.body.append(
            '<w:p><w:pPr><w:pStyle w:val="NoIndent"/></w:pPr><w:r><w:drawing>'
            '<wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="0" behindDoc="1" locked="1" layoutInCell="1" allowOverlap="1">'
            '<wp:simplePos x="0" y="0"/><wp:positionH relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionH>'
            '<wp:positionV relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionV>'
            f'<wp:extent cx="{cx}" cy="{cy}"/><wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/>'
            f'<wp:docPr id="{idx}" name="Sampul" descr="{escape(alt, {chr(34): "&quot;"})}"/><wp:cNvGraphicFramePr/>'
            f'{self._pic(idx, name, rid, cx, cy, border=False)}</wp:anchor></w:drawing></w:r>'
            '<w:r><w:br w:type="page"/></w:r></w:p>'
        )

    def list_of(self, kind):
        """Daftar Gambar atau Daftar Tabel (kind: 'Gambar' / 'Tabel')."""
        self.body.append(f'__LIST_{kind}__')

    def _list_xml(self, kind):
        return ''.join(f'<w:p><w:pPr><w:pStyle w:val="TOF"/></w:pPr>{run(text)}<w:r><w:tab/></w:r>{run(str(self.toc_pages.get(text, 0)))}</w:p>'
                       for text in self.captions[kind])

    def _block_xml(self, block):
        if block == '__TOC__':
            return self._toc_xml()
        if block.startswith('__LIST_'):
            return self._list_xml(block[7:-2])
        return block

    def toc(self):
        """Daftar isi sebagai field TOC berisi entri jadi (diisi saat save dari self.headings)."""
        self.body.append('__TOC__')

    def _toc_xml(self):
        out = ['<w:p><w:pPr><w:pStyle w:val="TOC1"/></w:pPr><w:r><w:fldChar w:fldCharType="begin"/></w:r>'
               '<w:r><w:instrText xml:space="preserve"> TOC \\o "1-2" \\h \\z \\u </w:instrText></w:r>'
               '<w:r><w:fldChar w:fldCharType="separate"/></w:r></w:p>']
        for level, text in self.headings:
            page = self.toc_pages.get(text, 0)
            out.append(f'<w:p><w:pPr><w:pStyle w:val="TOC{level}"/></w:pPr>{run(text, bold=(level == 1))}'
                       f'<w:r><w:tab/></w:r>{run(str(page), bold=(level == 1))}</w:p>')
        out.append('<w:p><w:pPr><w:pStyle w:val="TOC1"/></w:pPr><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p>')
        return ''.join(out)

    # ---- simpan ---------------------------------------------------------
    def save(self, out, title, author):
        ns = ('xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
              'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
              'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
              'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
              'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"')
        sect = ('<w:sectPr><w:footerReference w:type="default" r:id="rIdFooter"/><w:pgSz w:w="11906" w:h="16838"/>'
                '<w:pgMar w:top="2268" w:right="1701" w:bottom="1701" w:left="2268" w:header="709" w:footer="709" w:gutter="0"/>'
                '<w:titlePg/></w:sectPr>')
        document = f'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document {ns}><w:body>{"".join(self._block_xml(b) for b in self.body)}{sect}</w:body></w:document>'

        styles = '''<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:eastAsia="Times New Roman" w:cs="Times New Roman"/><w:sz w:val="24"/><w:szCs w:val="24"/><w:lang w:val="id-ID"/></w:rPr></w:rPrDefault>
<w:pPrDefault><w:pPr><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:jc w:val="both"/></w:pPr></w:pPrDefault></w:docDefaults>
<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/><w:pPr><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:ind w:firstLine="709"/><w:jc w:val="both"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="NoIndent"><w:name w:val="Tanpa Indentasi"/><w:basedOn w:val="Normal"/><w:pPr><w:ind w:firstLine="0"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:pageBreakBefore/><w:spacing w:after="360" w:line="360" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="center"/><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/><w:caps/><w:sz w:val="28"/><w:szCs w:val="28"/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="240" w:after="120" w:line="360" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="left"/><w:outlineLvl w:val="1"/></w:pPr><w:rPr><w:b/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="Heading3"><w:name w:val="heading 3"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="120" w:after="60" w:line="360" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="left"/><w:outlineLvl w:val="2"/></w:pPr><w:rPr><w:b/><w:i/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:ind w:firstLine="0"/><w:jc w:val="center"/></w:pPr><w:rPr><w:b/><w:sz w:val="32"/><w:szCs w:val="32"/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="Caption"><w:name w:val="caption"/><w:basedOn w:val="Normal"/><w:qFormat/><w:pPr><w:spacing w:before="60" w:after="240" w:line="360" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="center"/></w:pPr><w:rPr><w:b/><w:sz w:val="24"/><w:szCs w:val="24"/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="Figure"><w:name w:val="Gambar"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:before="120" w:after="0" w:line="240" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="center"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="ListParagraph"><w:name w:val="List Paragraph"/><w:basedOn w:val="Normal"/><w:pPr><w:ind w:left="1080" w:hanging="360" w:firstLine="0"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="Code"><w:name w:val="Kode Program"/><w:basedOn w:val="Normal"/><w:pPr><w:shd w:val="clear" w:color="auto" w:fill="F2F2F2"/><w:spacing w:after="0" w:line="240" w:lineRule="auto"/><w:ind w:left="284" w:firstLine="0"/><w:jc w:val="left"/></w:pPr><w:rPr><w:rFonts w:ascii="Courier New" w:hAnsi="Courier New" w:cs="Courier New"/><w:sz w:val="18"/><w:szCs w:val="18"/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="TableText"><w:name w:val="Isi Tabel"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:after="0" w:line="240" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="left"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="TOC1"><w:name w:val="toc 1"/><w:basedOn w:val="Normal"/><w:pPr><w:tabs><w:tab w:val="right" w:leader="dot" w:pos="7938"/></w:tabs><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:ind w:firstLine="0"/><w:jc w:val="left"/></w:pPr><w:rPr><w:b/></w:rPr></w:style>
<w:style w:type="paragraph" w:styleId="TOC2"><w:name w:val="toc 2"/><w:basedOn w:val="Normal"/><w:pPr><w:tabs><w:tab w:val="right" w:leader="dot" w:pos="7938"/></w:tabs><w:spacing w:after="0" w:line="360" w:lineRule="auto"/><w:ind w:left="480" w:firstLine="0"/><w:jc w:val="left"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="TOF"><w:name w:val="table of figures"/><w:basedOn w:val="Normal"/><w:pPr><w:tabs><w:tab w:val="right" w:leader="dot" w:pos="7938"/></w:tabs><w:spacing w:after="60" w:line="276" w:lineRule="auto"/><w:ind w:left="1134" w:right="567" w:hanging="1134" w:firstLine="0"/><w:jc w:val="left"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="Reference"><w:name w:val="Daftar Pustaka"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:after="120" w:line="360" w:lineRule="auto"/><w:ind w:left="709" w:hanging="709"/><w:jc w:val="left"/></w:pPr></w:style>
<w:style w:type="paragraph" w:styleId="Footer"><w:name w:val="footer"/><w:basedOn w:val="Normal"/><w:pPr><w:ind w:firstLine="0"/><w:jc w:val="center"/></w:pPr></w:style>
<w:style w:type="table" w:styleId="TableGrid"><w:name w:val="Table Grid"/><w:tblPr><w:tblBorders><w:top w:val="single" w:sz="4"/><w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/><w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/><w:insideV w:val="single" w:sz="4"/></w:tblBorders></w:tblPr></w:style>
</w:styles>'''

        abstract = (
            '<w:abstractNum w:abstractNumId="0"><w:multiLevelType w:val="singleLevel"/><w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="bullet"/><w:lvlText w:val="•"/><w:lvlJc w:val="left"/><w:pPr><w:ind w:left="1080" w:hanging="360"/></w:pPr><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr></w:lvl></w:abstractNum>'
            '<w:abstractNum w:abstractNumId="1"><w:multiLevelType w:val="singleLevel"/><w:lvl w:ilvl="0"><w:start w:val="1"/><w:numFmt w:val="decimal"/><w:lvlText w:val="%1."/><w:lvlJc w:val="left"/><w:pPr><w:ind w:left="1080" w:hanging="360"/></w:pPr></w:lvl></w:abstractNum>'
        )
        nums = ''.join(f'<w:num w:numId="{n}"><w:abstractNumId w:val="{a}"/><w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride></w:num>' for n, a in self.num_instances)
        numbering = f'<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">{abstract}{nums}</w:numbering>'

        footer = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
                  '<w:p><w:pPr><w:pStyle w:val="Footer"/></w:pPr><w:r><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r>'
                  '<w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>1</w:t></w:r><w:r><w:fldChar w:fldCharType="end"/></w:r></w:p></w:ftr>')
        settings = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
                    '<w:updateFields w:val="true"/><w:defaultTabStop w:val="709"/><w:compat><w:compatSetting w:name="compatibilityMode" w:uri="http://schemas.microsoft.com/office/word" w:val="15"/></w:compat></w:settings>')
        rels = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                '<Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                '<Relationship Id="rIdSettings" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings" Target="settings.xml"/>'
                '<Relationship Id="rIdNumbering" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/numbering" Target="numbering.xml"/>'
                '<Relationship Id="rIdFooter" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
                + ''.join(self.rels) + '</Relationships>')
        content_types = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                         '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                         '<Default Extension="png" ContentType="image/png"/>'
                         '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                         '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
                         '<Override PartName="/word/settings.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>'
                         '<Override PartName="/word/numbering.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.numbering+xml"/>'
                         '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
                         '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/></Types>')
        root_rels = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                     '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                     '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>')
        core = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
                'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
                f'<dc:title>{escape(title)}</dc:title><dc:creator>{escape(author)}</dc:creator><dc:language>id-ID</dc:language></cp:coreProperties>')

        with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
            z.writestr('[Content_Types].xml', content_types)
            z.writestr('_rels/.rels', root_rels)
            z.writestr('docProps/core.xml', core)
            z.writestr('word/document.xml', document)
            z.writestr('word/styles.xml', styles)
            z.writestr('word/numbering.xml', numbering)
            z.writestr('word/settings.xml', settings)
            z.writestr('word/footer1.xml', footer)
            z.writestr('word/_rels/document.xml.rels', rels)
            for name, path in self.media:
                z.write(path, f'word/media/{name}')
