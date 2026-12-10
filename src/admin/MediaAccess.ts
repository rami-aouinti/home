import {createContext} from 'react';
import type {Access} from './mediaTypes';
export const MediaAccess=createContext<Access|null>(null);
