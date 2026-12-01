import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="bg-ink flex aspect-square size-8 items-center justify-center rounded-md text-white">
                <AppLogoIcon className="size-6 text-white [--logo-cut:#0b0c0e]" />
            </div>
            <div className="ml-1 grid flex-1 text-left">
                <span className="font-display truncate text-base leading-none font-bold tracking-wide">
                    NEM<span className="text-brand">ART</span>
                </span>
                <span className="text-muted-foreground truncate text-[10px] leading-tight">Admin Console</span>
            </div>
        </>
    );
}
