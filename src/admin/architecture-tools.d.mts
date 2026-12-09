import type {Project} from '../publicContent';
type Node=Project['architecture'][number];type Edge=NonNullable<Project['connections']>[number];export type Graph={architecture:Node[];connections:Edge[]};
export const kinds:readonly NonNullable<Edge['kind']>[];
export const templateNames:string[];
export function validateGraph(graph:unknown):{errors:string[];warnings:string[]};
export function autoLayout(nodes:Node[],edges:Edge[]):Node[];
export function createTemplate(name:string):Graph;
