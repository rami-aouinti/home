import {portfolioThemes,isPortfolioTheme,type PortfolioThemeId} from '../portfolioThemes';
import './admin-themes.css';
export type AdminPalette='legacy'|PortfolioThemeId;
export const adminPaletteKey='studio-palette';
export function readAdminPalette():AdminPalette{
 try{const value=localStorage.getItem(adminPaletteKey);return isPortfolioTheme(value)?value:'legacy'}catch{return 'legacy'}
}
export function storeAdminPalette(value:AdminPalette){try{localStorage.setItem(adminPaletteKey,value);return true}catch{return false}}
export function AdminThemeStudio({value,dark,onChange,onMode,stored}:{value:AdminPalette;dark:boolean;onChange:(v:AdminPalette)=>void;onMode:(v:boolean)=>void;stored:boolean}){
 const mode=dark?'dark':'light';
 return <section className="studio-panel admin-theme-studio"><header className="admin-theme-heading"><div><p className="studio-kicker">PRIVATE INTERFACE</p><h1>Studio appearance</h1><p>Personalize the administration interface without changing the public portfolio or Workspace.</p></div><div className="admin-theme-mode" role="group" aria-label="Studio color mode"><button type="button" aria-pressed={!dark} onClick={()=>onMode(false)}>Light</button><button type="button" aria-pressed={dark} onClick={()=>onMode(true)}>Dark</button></div></header><p role="status">{stored?'Preferences are saved in this browser.':'Browser storage is unavailable. Changes apply to this session only.'}</p><div className="admin-theme-grid"><button type="button" aria-pressed={value==='legacy'} onClick={()=>onChange('legacy')}><ThemeSample colors={dark?['#10191e','#16262b','#edf5f4','#34494d','#91ded2']:['#f3f5f5','#ffffff','#172e32','#dce4e4','#155b62']}/><strong>Classic Studio</strong><small>Original appearance</small></button>{portfolioThemes.map(t=>{const [bg,panel,fg,,line,accent]=t[mode];return <button type="button" key={t.id} aria-pressed={value===t.id} onClick={()=>onChange(t.id)}><ThemeSample colors={[bg,panel,fg,line,accent]}/><strong>{t.name}</strong><small>{value===t.id?'Selected':'Apply palette'}</small></button>})}</div><div className="studio-actions"><button type="button" disabled={value==='legacy'} onClick={()=>onChange('legacy')}>Restore classic palette</button></div></section>
}
function ThemeSample({colors}:{colors:readonly string[]}){
 const [bg,panel,fg,line,accent]=colors;
 return <div className="admin-theme-sample" aria-hidden="true" style={{background:bg,borderColor:line,color:fg}}><div className="admin-theme-sample-nav" style={{background:panel}}><b style={{color:accent}}>RA.</b>{[0,1,2].map(n=><i key={n} style={{background:n===0?accent:line}}/>)}</div><div className="admin-theme-sample-main"><div style={{background:panel}}><i style={{background:accent}}/><span style={{background:fg}}/></div><div className="admin-theme-sample-cards">{[0,1].map(n=><div key={n} style={{background:panel}}><i style={{background:accent}}/><span style={{background:line}}/></div>)}</div></div></div>
}
