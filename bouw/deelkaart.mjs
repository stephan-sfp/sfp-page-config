// Bouw de acht deelkaarten uit één vastgelegde revisie van de merkbron.
// Gebruik: node bouw/deelkaart.mjs <pluginmap> [lokale checkout van de merkbron]
import { execFileSync } from 'node:child_process';
import { copyFileSync, mkdirSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import assert from 'node:assert/strict';

const bron = 'https://github.com/stephan-sfp/sfp-brand-source';
const revisie = 'e3e385f66b17bd68b182e23e261318d10a53c3eb';
const [, , plugin, lokaal] = process.argv;
assert(plugin, 'Geef de pluginmap op');
const werk = lokaal || mkdtempSync(join(tmpdir(), 'sfp-merk-'));
const git = (...args) => execFileSync('git', ['-C', werk, ...args], {encoding: 'utf8'}).trim();
const doel = join(plugin, 'assets', 'deelkaart');
const kopie = (pad, naam) => copyFileSync(join(werk, pad), join(doel, naam));

try {
    if (!lokaal) {
        git('init', '-q');
        git('fetch', '-q', '--depth=1', '--no-tags', bron + '.git', revisie);
        git('checkout', '-q', '--detach', 'FETCH_HEAD');
    }
    assert.equal(git('rev-parse', 'HEAD'), revisie);
    assert.equal(git('status', '--porcelain', '--', 'branding.md', 'fonts', 'logos'), '');
    mkdirSync(doel, {recursive: true});
    const md = readFileSync(join(werk, 'branding.md'), 'utf8');
    const tabel = md.split('\n').filter(l => l.startsWith('| ')).map(l => l.replaceAll('`', '').split('|').slice(1,-1).map(s => s.trim()));
    const merken = {};
    const fonts = tabel.filter(r => r[0].endsWith('.ttf'));
    const font = (naam, gewicht) => {
        const match = fonts.find(([bestand, , w]) => bestand.split('-')[0] === naam.replaceAll(' ', '') && w === gewicht);
        assert(match, 'Geen bestand in branding.md voor ' + naam);
        kopie('fonts/' + match[0], match[0]);
        return match[0];
    };
    for (const [code, , , host, talen] of tabel.filter(r => r.length === 5 && /^[a-z]+\.[a-z.]+$/.test(r[3]))) {
        const [, titel, , afstand] = tabel.find(r => r[0] === code && r.length === 4 && / \d{3}$/.test(r[1]));
        const [, familie, gewicht] = titel.match(/^(.+) (\d{3})$/);
        const dir = 'logos/' + code.toLowerCase() + '/png';
        const logos = {};
        for (const type of ['aa','ab','ac']) {
            const files = readdirSync(join(werk,dir)).filter(f => f.startsWith(type+'-') && f.endsWith('.png'));
            assert.equal(files.length, 1, code + ' ' + type);
            kopie(dir + '/' + files[0], files[0]);
            logos[type] = files[0];
        }
        merken[host] = {code, talen: talen.split(', ').map(t => t.slice(0,2)), kop: font(familie, gewicht),
            spatie: afstand.endsWith('em') ? parseFloat(afstand) : 0, logos};
    }
    assert.equal(Object.keys(merken).length, 8);
    const tekst = fonts.find(r => r[3].startsWith('Body van alle acht'))[1];
    const basis = {tekst: font(tekst,'400'), vet: font(tekst,'700')};
    for (const licentie of readdirSync(join(werk, 'fonts')).filter(f => /^OFL-.*\.txt$/.test(f))) {
        kopie('fonts/' + licentie, licentie);
    }
    kopie('LICENSE','LICENSE');
    writeFileSync(join(doel,'bron.json'),JSON.stringify({bron,revisie,basis,merken},null,2)+'\n');
} finally {
    if (!lokaal) rmSync(werk, {recursive:true,force:true});
}
