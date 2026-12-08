// Public profile configuration. Future API adapters can implement this contract.
export type ContactSettings={email:string;phone:string;showEmail:boolean;showPhone:boolean;linkedinUrl:string;websiteUrl:string;availability:'unspecified'|'available'|'open'|'unavailable';workModes:string[]};
export const emptyContact:ContactSettings={email:'',phone:'',showEmail:false,showPhone:false,linkedinUrl:'',websiteUrl:'',availability:'unspecified',workModes:[]};
export interface PublicProfile {
 name: string;
 headline: string;
 portraitUrl: string;
 resumeUrl: string;
 githubUrl: string;
 contact?:ContactSettings;
}
export const profile: Readonly<PublicProfile> = {
 name: 'Rami Aouinti',
 headline: 'PHP Backend Developer',
 portraitUrl: '/photo.jpg',
 resumeUrl: '/Rami-Resume.pdf',
 githubUrl: 'https://github.com/rami-aouinti',
};
