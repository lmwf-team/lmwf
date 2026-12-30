# Coding Style

The rules that the PHP code of LMWF follows. They do not depend on LMWF's own code, so a website made with LMWF can follow them too: see [Use it in a website](#use-it-in-a-website).

As many rules as possible are checked automatically. The checks are defined once, in two files shared by LMWF and the websites:

- [`dev/phpstan/rules.neon`](dev/phpstan/rules.neon) for PHPStan: level 10, [phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules), [ergebnis/phpstan-rules](https://github.com/ergebnis/phpstan-rules), and LMWF's own rules (`dev/phpstan/src`).
- [`dev/phpcs/ruleset.xml`](dev/phpcs/ruleset.xml) for PHP_CodeSniffer.

## Files

| Rule | Checked by |
| ---- | ---------- |
| `src/` only contains PHP files, organized into folders. Each folder corresponds to a namespace. | `SrcFolderRule` |
| Each file of `src/` defines one class, interface or enum, and nothing else. | `SrcFileRule` |
| The name and the namespace of a class match its path (PSR-4). This also applies to the tests. | phpcs (`TypeNameMatchesFileName`) |
| The code follows PSR-12. | phpcs (`PSR12`) |
| Every file starts with `declare(strict_types=1)`. | ergebnis (`declareStrictTypes`) |
| There are no unused imports (`use`). | phpcs (`UnusedUses`) |

## Classes

| Rule | Checked by |
| ---- | ---------- |
| Classes are final, or abstract if they are meant to be extended. | ergebnis (`final`) |
| Classes are immutable (`readonly`) whenever possible. | Not checked yet |
| Data is stored in structs: final readonly classes with only public properties, which check their values in their constructor and do not depend on any service. | Not checked yet |
| A namespace named `Struct` only contains structs, and the interfaces and abstract classes they are based on. | `StructRule` |
| Enums are in a namespace named `Enum`, which contains nothing else. | `EnumRule` |
| A class receives the services and the settings it needs through its constructor. It does not use global or static state, nor fetch them from the container. | Not checked yet |
| A method that overrides another one has the attribute `#[\Override]`. | PHPStan |

## Types and errors

| Rule | Checked by |
| ---- | ---------- |
| Everything has a type, including the content of arrays (in PHPDoc). A value whose type is not known is checked before it is used. | PHPStan (level 10) |
| Exceptions are for the developer's mistakes and the problems of the server. Anything else, such as what a user can cause, is part of the return type, with `#[\NoDiscard]` if ignoring it is dangerous. | Not checked yet, but PHPStan reports the return types that are not handled |
| Each exception has a code, which is a case of the project's enum of exception codes. An exception class can set the code itself. | `ExceptionCodeRule` |
| Each code is used exactly once, so that it is enough to find where an exception comes from. | `UniqueExceptionCodeRule` |

## Use it in a website

1. Install the tools:

   ```
   composer require --dev ergebnis/phpstan-rules phpstan/phpstan phpstan/phpstan-strict-rules slevomat/coding-standard squizlabs/php_codesniffer
   ```

2. Create an enum for the codes of the website's exceptions, backed by integers.

3. Include LMWF's rules in the configuration of PHPStan. Only the paths and the enum have to be defined:

   ```neon
   includes:
       - vendor/lmwf-team/lmwf/dev/phpstan/rules.neon
   parameters:
       lmwf:
           exceptionCode: MyApp\Enum\ExceptionCode
           # By default, "src" next to the "vendor" folder.
           # srcPath: %currentWorkingDirectory%/src
       paths:
           - src
           - tests
   ```

4. Include LMWF's rules in the configuration of PHP_CodeSniffer, and define the namespaces of the website:

   ```xml
   <?xml version="1.0"?>
   <ruleset name="MyApp">
       <file>src</file>
       <file>tests</file>
       <rule ref="./vendor/lmwf-team/lmwf/dev/phpcs/ruleset.xml"/>
       <rule ref="SlevomatCodingStandard.Files.TypeNameMatchesFileName">
           <properties>
               <property name="rootNamespaces" type="array">
                   <element key="src" value="MyApp"/>
                   <element key="tests" value="MyApp\Tests"/>
               </property>
           </properties>
       </rule>
   </ruleset>
   ```

A website can add its own rules to both files.
