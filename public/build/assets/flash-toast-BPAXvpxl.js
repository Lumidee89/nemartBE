import{K as l,r as c,j as e}from"./app-3DLUEtTM.js";import{c as i}from"./createLucideIcon-DOx7BzIm.js";import{X as o}from"./x-BO04iKt9.js";/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const m=[["circle",{cx:"12",cy:"12",r:"10",key:"1mglay"}],["path",{d:"m9 12 2 2 4-4",key:"dzmm74"}]],n=i("CircleCheck",m);/**
 * @license lucide-react v0.475.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const x=[["circle",{cx:"12",cy:"12",r:"10",key:"1mglay"}],["path",{d:"m15 9-6 6",key:"1uzhvr"}],["path",{d:"m9 9 6 6",key:"z0biqf"}]],u=i("CircleX",x);function f(){const{flash:s}=l().props,[r,t]=c.useState(null);return c.useEffect(()=>{if(s.error)t({type:"error",message:s.error});else if(s.success)t({type:"success",message:s.success});else return;const a=setTimeout(()=>t(null),4500);return()=>clearTimeout(a)},[s.success,s.error]),r?e.jsx("div",{role:"status","aria-live":"polite",className:"fixed inset-x-4 bottom-4 z-[60] flex justify-center sm:inset-x-auto sm:right-6 sm:bottom-6",children:e.jsxs("div",{className:"bg-ink flex max-w-md items-start gap-3 rounded-2xl px-4 py-3 text-sm text-white shadow-2xl",children:[r.type==="success"?e.jsx(n,{className:"text-brand mt-0.5 size-4 shrink-0"}):e.jsx(u,{className:"mt-0.5 size-4 shrink-0 text-red-400"}),e.jsx("p",{className:"flex-1",children:r.message}),e.jsx("button",{onClick:()=>t(null),"aria-label":"Dismiss",className:"text-white/60 hover:text-white",children:e.jsx(o,{className:"size-4"})})]})}):null}export{n as C,f as F,u as a};
