        <footer
            class="w-full mx-auto bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-300 pt-10 pr-5 pb-10 pl-5 text-sm font-['Pixelify_Sans']">
            <div class="w-[75%] flex max-sm:block max-lg:block flex-wrap justify-between gap-[30px] mx-auto">
                <section class="flex-1 basis-[200px] max-lg:py-5">
                    <h3 class="text-lg text-gray-900 dark:text-gray-100 max-lg:text-center max-lg:text-xl font-bold">Créditos</h3>
                    <p class="max-lg:text-base max-lg:text-center">
                        Site desenvolvido por alunos da Estácio São Luís.
                    </p>
                    <p class="mt-2 max-lg:text-center">
                        <a href="{{ route('about') }}" class="text-brand-blue dark:text-brand-green hover:underline">Conheça nossa equipe</a>
                    </p>
                </section>
                <section class="flex-1 basis-[200px] max-lg:py-5">
                    <h3 class="text-lg text-gray-900 dark:text-gray-100 max-lg:text-center max-lg:text-xl font-bold">Sobre o Curso</h3>
                    <p class="max-lg:text-base max-lg:text-center">Ciência da Computação - Universidade Estácio de Sá</p>
                    <p class="max-lg:text-base max-lg:text-center">Campus São Luís</p>
                </section>
                <section class="flex-1 basis-[200px] max-lg:py-5">
                    <h3 class="text-lg text-gray-900 dark:text-gray-100 max-lg:text-center max-lg:text-xl font-bold">Contato & Links</h3>
                    <address class="not-italic">
                        <p class="max-lg:text-base hover:underline duration-300 max-lg:text-center">
                            <a href="{{ route('atletica') }}" class="hover:text-brand-blue dark:hover:text-brand-green">Atlética Chronos</a>
                        </p>
                        <p class="max-lg:text-base hover:underline duration-300 max-lg:text-center">
                            <a href="https://www.instagram.com/atleticachronos/" target="_blank" rel="noopener noreferrer" class="hover:text-brand-blue dark:hover:text-brand-green">Instagram da Atlética</a>
                        </p>
                        <p class="max-lg:text-base hover:underline duration-300 max-lg:text-center">
                            <a href="https://www.instagram.com/computacaoestacioslz/" target="_blank" rel="noopener noreferrer" class="hover:text-brand-blue dark:hover:text-brand-green">Instagram da Computação Estácio São Luís</a>
                        </p>
                    </address>
                </section>
            </div>
            <div class="text-center mt-5 border-t border-gray-300 dark:border-gray-700 pt-7">
                <p class="text-gray-900 dark:text-gray-100 italic">© {{ now()->format('Y') }} NerdHub - Todos os direitos reservados.</p>
            </div>
        </footer>