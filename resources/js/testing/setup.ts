import '@testing-library/jest-dom';

// jsdom não implementa ResizeObserver — os componentes Radix (Checkbox,
// Select) usam para medir tamanho. Sem isso, qualquer teste que monte um
// deles quebra no efeito de layout, não no que o teste realmente verifica.
class ResizeObserverStub {
    observe() {}
    unobserve() {}
    disconnect() {}
}

// eslint-disable-next-line @typescript-eslint/no-explicit-any
(globalThis as any).ResizeObserver ??= ResizeObserverStub;
