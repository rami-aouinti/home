import {renderToString} from 'react-dom/server';
import {App} from './App';
export function render(lang=0){return renderToString(<App lang={lang}/>);}
