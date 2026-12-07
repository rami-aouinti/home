// Public profile configuration. Future API adapters can implement this contract.
export interface PublicProfile {
 name: string;
 headline: string;
 portraitUrl: string;
 resumeUrl: string;
 githubUrl: string;
}
export const profile: Readonly<PublicProfile> = {
 name: 'Rami Aouinti',
 headline: 'PHP Backend Developer',
 portraitUrl: '/photo.jpg',
 resumeUrl: '/Rami-Resume.pdf',
 githubUrl: 'https://github.com/rami-aouinti',
};
